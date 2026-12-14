<?php

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\Security\CaptchaChecker;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CaptchetatProxyController extends AbstractController
{
    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $captchetatClientId,
        private readonly string $captchetatApiUrl,
        private readonly LoggerInterface $logger,
        private readonly CaptchaChecker $captchaChecker,
    ) {}

    /**
     * @Route("/captchetat-proxy", name="captchetat_proxy", options={"i18n" = false}, methods={"GET", "POST"})
     */
    public function proxy(Request $request): Response
    {
        if ('' === $this->captchetatClientId) {
            $this->logger->error(message: 'Captchetat proxy failed because client id is missing.');

            return new Response(content: '', status: Response::HTTP_BAD_GATEWAY);
        }

        if ($request->isMethod(method: 'POST')) {
            $payload = json_decode(json: $request->getContent(), associative: true);
            if (!\is_array(value: $payload) || !isset($payload['uuid'], $payload['code'])) {
                return new JsonResponse(data: ['success' => false], status: Response::HTTP_BAD_REQUEST);
            }

            $success = $this->captchaChecker->__invoke(
                captcha: json_encode(value: ['uuid' => $payload['uuid'], 'code' => $payload['code']]),
                ip: $request->getClientIp() ?? ''
            );

            return new JsonResponse(data: [
                'success' => $success,
            ]);
        }

        $query = [];
        foreach (['get', 'c', 't'] as $key) {
            if ($request->query->has(key: $key)) {
                $query[$key] = $request->query->get(key: $key);
            }
        }

        try {
            $token = $this->captchaChecker->fetchAccessToken();

            if (null === $token) {
                throw new \RuntimeException(message: 'Captchetat proxy failed because access_token is null.');
            }

            $upstream = $this->client->request(method: 'GET', url: $this->captchetatApiUrl, options: [
                'headers' => ['Authorization' => "Bearer {$token}"],
                'query' => $query,
            ]);

            $contentType = $upstream->getHeaders(throw: false)['content-type'][0] ?? 'application/json';
            $statusCode = $upstream->getStatusCode();

            if (Response::HTTP_OK !== $statusCode) {
                $this->logger->warning(message: 'Captchetat proxy received a non successful response.', context: [
                    'statusCode' => $statusCode,
                    'get' => $request->query->get(key: 'get'),
                ]);
            }

            return new Response(content: $upstream->getContent(throw: false), status: $statusCode, headers: [
                'Content-Type' => $contentType,
            ]);
        } catch (\Throwable $exception) {
            $this->logger->error(message: 'Captchetat proxy request failed.', context: [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'get' => $request->query->get(key: 'get'),
            ]);

            return new Response(content: '', status: Response::HTTP_BAD_GATEWAY);
        }
    }
}
