<?php

namespace Capco\UserBundle\FranceConnect;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\DBAL\Enum\EnumSSOEnvironmentType;
use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;
use Capco\AppBundle\Exception\FranceConnectAuthenticationException;
use Capco\AppBundle\Repository\FranceConnectSSOConfigurationRepository;
use Capco\UserBundle\Hwi\FeatureChecker;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use Capco\UserBundle\Jwt\Jwt;
use Capco\UserBundle\Security\JWT as SecurityJwt;
use Firebase\JWT\CachedKeySet;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Http\Client\Common\HttpMethodsClientInterface;
use HWI\Bundle\OAuthBundle\OAuth\Exception\HttpTransportException;
use HWI\Bundle\OAuthBundle\OAuth\RequestDataStorageInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwner\GenericOAuth2ResourceOwner;
use HWI\Bundle\OAuthBundle\OAuth\Response\PathUserResponse;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\OAuth\State\State;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use HWI\Bundle\OAuthBundle\Security\Helper\NonceGenerator;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\HttpFoundation\Request as HttpRequest;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Diagramme de séquence présentant de manière détaillée les interactions entre
 * l'usager, FranceConnect et le fournisseur de service :
 * https://docs.partenaires.franceconnect.gouv.fr/fs/fs-technique/fs-technique-oidc-flux/#diagramme-de-sequence-franceconnect.
 */
class FranceConnectResourceOwner extends GenericOAuth2ResourceOwner
{
    /**
     * @var array{identifier: string, email: string, firstname: string, lastname: string, nickname: string, birthplace: string}
     */
    protected $paths = [
        'identifier' => 'sub',
        'email' => 'email',
        'firstname' => 'given_name',
        'lastname' => 'family_name',
        'nickname' => 'preferred_username',
        'birthplace' => 'birthplace',
    ];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        HttpMethodsClientInterface $hwiHttpClient,
        HttpUtils $httpUtils,
        array $options,
        string $name,
        RequestDataStorageInterface $hwiStorage,
        private readonly RequestStack $requestStack,
        private readonly RedisCache $redisCache,
        private readonly OptionsModifierInterface $optionsModifier,
        private readonly FeatureChecker $featureChecker,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
        private readonly FranceConnectSSOConfigurationRepository $repository,
        private readonly Jwt $jwt
    ) {
        $this->httpClient = $hwiHttpClient;
        $this->httpUtils = $httpUtils;
        $this->name = $name;
        $this->storage = $hwiStorage;

        $options = $this->optionsModifier->modifyOptions(options: $options, resourceOwner: $this);

        if (!empty($options['paths'])) {
            $this->addPaths(paths: $options['paths']);
        }
        unset($options['paths']);

        if (!empty($options['options'])) {
            $options += $options['options'];
        }

        unset($options['options']);

        // Resolve merged options
        $resolver = new OptionsResolver();
        $this->configureOptions(resolver: $resolver);

        $this->options = $resolver->resolve(options: $options);

        $this->state = new State(parameters: $this->options['state'] ?: null);

        $this->configure();
    }

    /**
     * @param mixed $redirectUri
     *
     * @throws InvalidArgumentException
     */
    public function getAuthorizationUrl($redirectUri, array $extraParameters = []): string
    {
        if (!$this->featureChecker->isServiceEnabled(service: 'franceconnect')) {
            throw new AuthenticationException(message: 'FranceConnect is not enabled');
        }

        // https://partenaires.franceconnect.gouv.fr/fcp/fournisseur-service#glossary
        $nonce = NonceGenerator::generate();

        /** * @var CacheItem $tokens  */
        $tokens = $this->redisCache
            ->getItem(key: FranceConnectOptionsModifier::REDIS_FRANCE_CONNECT_TOKENS_CACHE_KEY . '-' . $this->requestStack->getSession()->getId())
            ->get()
        ;

        if (!empty($tokens)) {
            $nonce = $tokens['nonce'];

            if (isset($tokens['state'])) {
                $this->state->setCsrfToken(token: $tokens['state']);
            }
        }

        $extraParameters = array_merge($extraParameters, [
            'nonce' => $nonce,
            'acr_values' => 'eidas1',
        ]);

        return parent::getAuthorizationUrl(redirectUri: $redirectUri, extraParameters: $extraParameters);
    }

    public function getAccessToken(
        HttpRequest $request,
        $redirectUri,
        array $extraParameters = []
    ): array {
        $extraParameters = array_merge($extraParameters, [
            'client_id' => $this->options['client_id'],
            'client_secret' => $this->options['client_secret'],
        ]);

        $this->handleErrors();

        try {
            $accessToken = parent::getAccessToken(request: $request, redirectUri: $redirectUri, extraParameters: $extraParameters);
        } catch (AuthenticationException $e) {
            $this->requestStack->getSession()->getFlashBag()->add(
                'danger',
                $this->translator->trans(id: 'france-connect-error-retrieving-access-token'),
            );

            throw $e;
        }

        return $accessToken;
    }

    public function checkSignature(string $token, FranceConnectSSOConfiguration $fcConfiguration): void
    {
        // Check signature
        // https://docs.partenaires.franceconnect.gouv.fr/fs/migration/fs-migration-diff-v1-v2/#modification-des-algorithmes-de-signature

        if (!$fcConfiguration->isUseV2()) {
            return;
        }

        // Doc for checking signature with JWT:
        // https://github.com/firebase/php-jwt?tab=readme-ov-file#using-cached-key-sets

        // The URI for the JWKS you wish to cache the results from
        $jwksUri = $this->resolveV2Endpoint(fcConfiguration: $fcConfiguration) . '/api/v2/jwks';

        // Create an HTTP client (can be any PSR-7 compatible HTTP client)
        $httpClient = new Client();

        // Create an HTTP request factory (can be any PSR-17 compatible HTTP request factory)
        $httpFactory = new HttpFactory();

        // Create a cache item pool (can be any PSR-6 compatible cache item pool)
        $cacheItemPool = $this->redisCache;

        $keySet = new CachedKeySet(
            jwksUri: $jwksUri,
            httpClient: $httpClient,
            httpFactory: $httpFactory,
            cache: $cacheItemPool,
            expiresAfter: null, // $expiresAfter int seconds to set the JWKS to expire
            rateLimit: true  // $rateLimit    true to enable rate limit of 10 RPS on lookup of invalid keys
        );

        try {
            $this->jwt->decode(jwt: $token, keyOrKeyArray: $keySet);
        } catch (ExpiredException) {
            $this->logger->warning(message: 'FranceConnect token expired');
            $errorMessage = $this->translator->trans(id: 'france-connect-token-expired');
            $this->requestStack->getSession()->getFlashBag()->add('danger', $errorMessage);

            throw new AuthenticationException(message: 'FranceConnect token expired.');
        } catch (SignatureInvalidException) {
            $this->logger->error(message: 'FranceConnect signature verification failed');

            throw new AuthenticationException(message: 'FranceConnect signature verification failed.');
        } catch (\Throwable $exception) {
            $this->logger->error(message: 'FranceConnect token verification failed.', context: [
                'exception' => $exception,
            ]);

            throw new AuthenticationException(message: 'FranceConnect token verification failed.', code: 0, previous: $exception);
        }
    }

    public function getScope(): string
    {
        $scope = [];

        if ($this->optionsModifier instanceof FranceConnectOptionsModifier) {
            $allowedData = $this->optionsModifier->getAllowedData();
            $scope = array_merge(['openid'], $allowedData);
        }

        return implode(separator: ' ', array: $scope);
    }

    /**
     * @param mixed $csrfToken
     */
    public function isCsrfTokenValid($csrfToken): bool
    {
        // Mark token valid when validation is disabled
        if (!$this->options['csrf']) {
            return true;
        }

        if (null === $csrfToken) {
            throw new AuthenticationException(message: 'Given CSRF token is not valid.');
        }

        try {
            return null !== $this->storage->fetch(resourceOwner: $this, key: urldecode(string: (string) $csrfToken), type: 'csrf_state');
        } catch (\InvalidArgumentException) {
            throw new AuthenticationException(message: 'Given CSRF token is not valid.');
        }
    }

    /**
     * @param array<string, string> $accessToken
     * @param array<string, mixed>  $extraParameters
     *
     * @return PathUserResponse|UserResponseInterface
     *
     * @throws ClientExceptionInterface
     * @throws RedirectionExceptionInterface
     * @throws ServerExceptionInterface
     */
    public function getUserInformation(array $accessToken, array $extraParameters = [])
    {
        $fcConfiguration = $this->repository->find(id: 'franceConnect');

        if (null === $fcConfiguration) {
            throw new AuthenticationException(message: 'FranceConnect configuration not found.');
        }

        if (!$fcConfiguration->isUseV2()) {
            return parent::getUserInformation(accessToken: $accessToken, extraParameters: $extraParameters);
        }

        $errorMessage = $this->translator->trans(id: 'france-connect-error-retrieving-user-info');

        try {
            $content = $this->httpRequest(
                url: $this->normalizeUrl(url: $this->options['infos_url'], parameters: $extraParameters),
                content: null,
                headers: ['Authorization' => 'Bearer ' . $accessToken['access_token']]
            );
        } catch (HttpTransportException $e) {
            $this->requestStack->getSession()->getFlashBag()->add('danger', $errorMessage);

            throw new AuthenticationException(message: 'Error while retrieving information from FranceConnect.', code: $e->getCode(), previous: $e);
        }

        if (200 !== $content->getStatusCode()) {
            $this->logger->error(message: 'Error at retrieving information from FranceConnect.', context: [
                'response' => $content,
                'response_code' => $content->getStatusCode(),
                'response_body' => $content->getBody(),
            ]);
            $this->requestStack->getSession()->getFlashBag()->add('danger', $errorMessage);

            throw new AuthenticationException(message: 'Error at retrieving information from FranceConnect.');
        }

        $token = $content->getBody();

        $this->checkSignature(token: $token, fcConfiguration: $fcConfiguration);

        $payloadFromJWT = SecurityJwt::getPayloadFromJWT(token: $token);

        $response = $this->getUserResponse();
        $response->setData(data: $payloadFromJWT);
        $response->setResourceOwner(resourceOwner: $this);
        $response->setOAuthToken(token: new OAuthToken(accessToken: $accessToken));

        return $response;
    }

    public function handles(HttpRequest $request)
    {
        return $request->query->has(key: 'code') || $request->query->has(key: 'error');
    }

    public function handleErrors(): void
    {
        // https://docs.partenaires.franceconnect.gouv.fr/fs/fs-technique/fs-technique-erreurs/
        $query = $this->requestStack->getCurrentRequest()->query;

        if ($query->has(key: 'error')) {
            $errorCode = $query->get(key: 'error');

            if ('access_denied' === $errorCode) {
                $message = $this->translator->trans(id: 'france-connect-access-denied');
            } elseif (\in_array(needle: $errorCode, haystack: ['server_error', 'temporarily_unavailable'], strict: true)) {
                $message = $this->translator->trans(id: 'france-connect-unavailable');
            } else {
                $message = $this->translator->trans(id: 'france-connect-connection-error');
            }
            $this->requestStack->getSession()->getFlashBag()->add('danger', $message);

            throw new FranceConnectAuthenticationException(message: $message);
        }
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions(resolver: $resolver);

        $resolver
            ->setDefaults(defaults: [
                'scope' => $this->getScope(),
            ])
            ->setRequired(optionNames: 'logout_url')
        ;
    }

    private function resolveV2Endpoint(FranceConnectSSOConfiguration $fcConfiguration): string
    {
        $configuredUrls = array_filter(array: [
            $fcConfiguration->getAuthorizationUrl(),
            $fcConfiguration->getAccessTokenUrl(),
            $fcConfiguration->getUserInfoUrl(),
            $fcConfiguration->getLogoutUrl(),
        ]);

        foreach (FranceConnectSSOConfiguration::ENDPOINTS_V2 as $endpoint) {
            foreach ($configuredUrls as $configuredUrl) {
                if (str_starts_with(haystack: $configuredUrl, needle: $endpoint)) {
                    return $endpoint;
                }
            }
        }

        $environment = $fcConfiguration->getEnvironment();

        if (
            \is_string(value: $environment)
            && isset(FranceConnectSSOConfiguration::ENDPOINTS_V2[$environment])
        ) {
            return FranceConnectSSOConfiguration::ENDPOINTS_V2[$environment];
        }

        return FranceConnectSSOConfiguration::ENDPOINTS_V2[EnumSSOEnvironmentType::TESTING];
    }
}
