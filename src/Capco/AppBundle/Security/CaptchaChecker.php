<?php

namespace Capco\AppBundle\Security;

use Capco\AppBundle\Toggle\Manager;
use Psr\Log\LoggerInterface;
use ReCaptcha\ReCaptcha;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class CaptchaChecker
{
    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly Manager $toggle,
        private readonly string $turnstilePrivateKey,
        private readonly string $recaptchaPrivateKey,
        private readonly string $captchetatClientId,
        private readonly string $captchetatClientSecret,
        private readonly string $captchetatTokenUrl,
        private readonly string $captchetatValidateUrl,
        private readonly string $environment,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @see https://developers.cloudflare.com/turnstile/get-started/server-side-validation/
     */
    public function __invoke(string $captcha, string $ip): bool
    {
        if ('test' === $this->environment) {
            return true;
        }

        if ($this->toggle->isActive(name: Manager::captchetat)) {
            if ('' === $this->captchetatClientId) {
                $this->logger->error(message: 'Captchetat validation failed because client id is missing.');

                return false;
            }

            $payload = json_decode(json: $captcha, associative: true);
            if (!\is_array(value: $payload) || !isset($payload['uuid']) || !isset($payload['code'])) {
                $this->logger->warning(message: 'Captchetat validation failed because payload is invalid.');

                return false;
            }

            try {
                $token = $this->fetchAccessToken();

                if (null === $token) {
                    throw new \RuntimeException(message: 'Captchat validation failed because access_token is null.');
                }

                $response = $this->client->request(method: 'POST', url: $this->captchetatValidateUrl, options: [
                    'headers' => [
                        'Authorization' => sprintf('Bearer %s', $token),
                        'Content-Type' => 'application/json',
                    ],
                    'json' => ['uuid' => $payload['uuid'], 'code' => $payload['code']],
                ]);

                $statusCode = $response->getStatusCode();
                $raw = $response->getContent(throw: false);
                $content = json_decode(json: $raw, associative: true);

                $contentIndicatesSuccess = false;

                if (\is_bool(value: $content)) {
                    $contentIndicatesSuccess = $content;
                } elseif (isset($content['success'])) {
                    $contentIndicatesSuccess = $content['success'];
                } elseif (isset($content['resultat'])) {
                    $contentIndicatesSuccess = $content['resultat'];
                }

                $success = Response::HTTP_OK === $statusCode && $contentIndicatesSuccess;

                if (!$success) {
                    $this->logger->warning(message: 'Captchetat validation failed.', context: [
                        'statusCode' => $statusCode,
                        'uuid' => $payload['uuid'],
                    ]);
                }

                return $success;
            } catch (\Throwable $exception) {
                $this->logger->error(message: 'Captchetat validation request failed.', context: [
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return false;
            }
        }

        if ($this->toggle->isActive(name: Manager::turnstile_captcha)) {
            $response = $this->client->request(
                method: 'POST',
                url: 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                options: [
                    'body' => [
                        'secret' => $this->turnstilePrivateKey,
                        'response' => $captcha,
                        'remoteip' => $ip,
                    ],
                ]
            );

            $statusCode = $response->getStatusCode();
            $content = $response->toArray();

            return Response::HTTP_OK === $statusCode && $content['success'];
        }
        $recaptcha = new ReCaptcha(secret: $this->recaptchaPrivateKey);

        return $recaptcha->verify(response: $captcha, remoteIp: $ip)->isSuccess();
    }

    public function fetchAccessToken(): ?string
    {
        $response = $this->client->request(method: 'POST', url: $this->captchetatTokenUrl, options: [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Authorization' => 'Basic ' . base64_encode(string: $this->captchetatClientId . ':' . $this->captchetatClientSecret),
            ],
            'body' => http_build_query(data: [
                'grant_type' => 'client_credentials',
                'scope' => 'piste.captchetat',
            ]),
        ]);

        $responseContent = $response->toArray();

        if (!isset($responseContent['access_token'])) {
            return null;
        }

        return $responseContent['access_token'];
    }
}
