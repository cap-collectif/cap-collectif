<?php

declare(strict_types=1);

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Toggle\Manager;
use Overblog\GraphQLBundle\Controller\GraphController as BaseController;
use Overblog\GraphQLBundle\Request\BatchParser;
use Overblog\GraphQLBundle\Request\Executor;
use Overblog\GraphQLBundle\Request\Parser;
use Overblog\GraphQLBundle\Request\ParserInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;

class GraphQLController extends BaseController
{
    final public const PREVIEW_HEADER = 'application/vnd.cap-collectif.preview+json';
    private const SCHEMA_PUBLIC = 'public';
    private const SCHEMA_PREVIEW = 'preview';
    private const SCHEMA_INTERNAL = 'internal';
    private const SCHEMA_DEV = 'dev';
    private const ENV_DEV = 'dev';
    private const ENV_TEST = 'test';
    private const ENV_PROD = 'prod';

    private readonly ParserInterface $batchParser;
    private readonly Executor $requestExecutor;
    private readonly Parser $requestParser;
    private readonly bool $useApolloBatchingMethod;

    public function __construct(
        BatchParser $batchParser,
        Executor $requestExecutor,
        Parser $requestParser,
        private readonly LoggerInterface $logger,
        private readonly Manager $manager,
        private readonly string $env,
        private readonly ParticipantAuthentication $participantAuthentication
    ) {
        parent::__construct(batchParser: $batchParser, requestExecutor: $requestExecutor, requestParser: $requestParser, shouldHandleCORS: false, graphQLBatchingMethod: $graphqlBatchingMethod = 'apollo');
        $this->batchParser = $batchParser;
        $this->requestExecutor = $requestExecutor;
        $this->requestParser = $requestParser;
        $this->useApolloBatchingMethod = 'apollo' === $graphqlBatchingMethod;
    }

    /**
     * @Route("/graphql", name="graphql_endpoint", defaults={"_feature_flags" = "public_api"}, options={"i18n" = false})
     * @Route("/graphql/{schemaName}", name="graphql_multiple_endpoint", requirements={"schemaName" = "public|internal|dev"}, options={"i18n" = false})
     */
    public function endpointAction(Request $request, ?string $schemaName = null): Response
    {
        if (!$schemaName) {
            $schemaName = self::SCHEMA_PUBLIC;
            if (self::PREVIEW_HEADER === $request->headers->get(key: 'accept')) {
                $schemaName = self::SCHEMA_PREVIEW;
            }
        }
        if (self::SCHEMA_DEV === $schemaName && self::ENV_PROD === $this->env) {
            $this->logger->warning(message: 'trying to access dev schema in prod environment.');

            throw new BadRequestHttpException(message: 'trying to access dev schema in prod environment.');
        }

        try {
            return $this->createResponse(request: $request, schemaName: $schemaName, batched: false);
        } catch (BadRequestHttpException $e) {
            if (self::SCHEMA_PUBLIC === $schemaName || self::SCHEMA_PREVIEW === $schemaName) {
                $this->logger->warning(message: 'Wrong public query');

                return new Response(content: 'Wrong public query', status: Response::HTTP_BAD_REQUEST);
            }

            throw $e;
        }
    }

    /**
     * See https://github.com/overblog/GraphQLBundle/blob/master/src/Controller/GraphController.php.
     */
    private function createResponse(Request $request, ?string $schemaName, bool $batched): Response
    {
        if ('OPTIONS' === $request->getMethod()) {
            $response = new JsonResponse(data: [], status: 200);
            $this->addCORSAndCacheHeadersIfNeeded(response: $response, request: $request);

            return $response;
        }

        if ('POST' !== $request->getMethod()) {
            $response = new JsonResponse(data: '', status: 405);
            $this->addCORSAndCacheHeadersIfNeeded(response: $response, request: $request);

            return $response;
        }

        if ($this->manager->isActive(name: Manager::graphql_introspection)) {
            $this->requestExecutor->enableIntrospectionQuery();
        }

        try {
            $this->participantAuthentication->authenticate(request: $request);
        } catch (ParticipantNotFoundException) {
            $response = new JsonResponse(data: ['errors' => [['message' => 'Invalid participant cookie.', 'extensions' => ['code' => 'INVALID_PARTICIPANT_COOKIE']]]], status: 401);
            $this->addCORSAndCacheHeadersIfNeeded(response: $response, request: $request);

            return $response;
        }

        if ($this->participantAuthentication->getParticipant()
            && (($request->headers->has(key: 'Origin') && $request->headers->get(key: 'Origin') !== $request->getSchemeAndHttpHost())
                || 'cross-site' === $request->headers->get(key: 'Sec-Fetch-Site'))) {
            $response = new JsonResponse(data: ['errors' => [['message' => 'Cross-site participant request denied.']]], status: 403);
            $response->setPrivate();
            $response->headers->addCacheControlDirective(key: 'no-store');

            return $response;
        }

        $payload = $this->processQuery(request: $request, schemaName: $schemaName, batched: $batched);

        // look for a syntax error in graphql response
        $syntaxError = false;
        if (isset($payload['errors']) && \count(value: $payload['errors']) > 0) {
            foreach ($payload['errors'] as $error) {
                if (str_contains(haystack: (string) $error['message'], needle: 'Syntax Error')) {
                    $syntaxError = true;

                    break;
                }
            }
        }

        $statusCode = $syntaxError ? 400 : 200;
        $response = new JsonResponse(data: $payload, status: $statusCode);
        $this->addCORSAndCacheHeadersIfNeeded(response: $response, request: $request);

        return $response;
    }

    private function addCORSAndCacheHeadersIfNeeded(Response $response, Request $request): void
    {
        // We make sure to handle CORS correctly in development/testing
        if (self::ENV_DEV === $this->env || self::ENV_TEST === $this->env) {
            $response->headers->set(
                key: 'Access-Control-Allow-Origin',
                values: $request->headers->get(key: 'Origin') ?? '*',
                replace: true
            );
            $response->headers->set(key: 'Access-Control-Allow-Credentials', values: 'true', replace: true);
            $response->headers->set(
                key: 'Access-Control-Allow-Headers',
                values: 'Accept, Accept-Language, Origin, Content-Type, Authorization, SetBySymfonyShouldBeOnDevOnly',
                replace: true
            );
            $response->headers->set(key: 'Access-Control-Allow-Methods', values: 'OPTIONS, POST', replace: true);
            $response->headers->set(key: 'Access-Control-Max-Age', values: '3600', replace: true);
        }

        // Even a credential-free mutation can return a newly created participant token.
        $response->setPrivate();
        $response->headers->addCacheControlDirective(key: 'no-store');
    }

    private function processQuery(Request $request, ?string $schemaName, bool $batched): array
    {
        if ($batched) {
            $payload = $this->processBatchQuery(request: $request, schemaName: $schemaName);
        } else {
            $payload = $this->processNormalQuery(request: $request, schemaName: $schemaName);
        }

        return $payload;
    }

    private function processBatchQuery(Request $request, ?string $schemaName = null): array
    {
        $queries = $this->batchParser->parse(request: $request);
        $payloads = [];
        foreach ($queries as $query) {
            $payload = $this->requestExecutor
                ->execute(schemaName: $schemaName, request: [
                    'query' => $query['query'],
                    'variables' => $query['variables'],
                ])
                ->toArray()
            ;
            if (!$this->useApolloBatchingMethod) {
                $payload = ['id' => $query['id'], 'payload' => $payload];
            }
            $payloads[] = $payload;
        }

        return $payloads;
    }

    private function processNormalQuery(Request $request, ?string $schemaName = null): array
    {
        $params = $this->requestParser->parse(request: $request);

        return $this->requestExecutor->execute(schemaName: $schemaName, request: $params)->toArray();
    }
}
