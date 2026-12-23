<?php

namespace Capco\UserBundle\OpenID;

use Capco\AppBundle\Helper\EnvHelper;
use Capco\UserBundle\Hwi\FeatureChecker;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use Capco\UserBundle\Security\JWT;
use HWI\Bundle\OAuthBundle\OAuth\RequestDataStorageInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwner\GenericOAuth2ResourceOwner;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\Security\Core\Authentication\Token\OAuthToken;
use Psr\Log\LoggerInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class OpenIDResourceOwner extends GenericOAuth2ResourceOwner
{
    protected array $paths = [
        'identifier' => 'sub',
    ];

    private ?string $instanceName = null;

    public function __construct(
        HttpClientInterface $hwiHttpClient,
        HttpUtils $httpUtils,
        array $options,
        string $name,
        RequestDataStorageInterface $hwiStorage,
        OptionsModifierInterface $optionsModifier,
        private readonly FeatureChecker $featureChecker,
        private readonly LoggerInterface $logger
    ) {
        $this->name = $name;
        $options = $optionsModifier->modifyOptions(options: $options, resourceOwner: $this);

        parent::__construct(httpClient: $hwiHttpClient, httpUtils: $httpUtils, options: $options, name: $name, storage: $hwiStorage);
    }

    // TODO: please save this configuration in BO instead.
    public function isRefreshingUserInformationsAtEveryLogin(): bool
    {
        return match ($this->getInstanceName()) {
            'occitanie', 'occitanie-dedicated', 'occitanie-preprod', 'catp', 'cd59' => true,
            default => false,
        };
    }

    // TODO: please save this configuration in BO instead.
    public function isUsingAuthorizationHeaderToGetAccessToken(): bool
    {
        return match ($this->getInstanceName()) {
            'pe', 'parlons-energies', 'catp' => true,
            default => false,
        };
    }

    // TODO: please save this configuration in BO instead.
    public function getScope(): string
    {
        return match ($this->getInstanceName()) {
            'carpentras' => 'openid email family_name given_name',
            'catp' => 'openid profile user-id user-ca',
            'pe', 'parlons-energies' => 'openid email givenName',
            default => 'openid email profile',
        };
    }

    public function getUserInformation(
        array $accessToken,
        array $extraParameters = []
    ): UserResponseInterface {
        $this->paths = (new OpenIDPathMapper(
            instance: EnvHelper::get(key: 'SYMFONY_INSTANCE_NAME')
        ))->getOpenIDMapping();

        $resolvedAccessToken = $this->resolveAccessToken(accessToken: $accessToken);
        $content = isset($accessToken['id_token'])
            ? $this->resolveTokenPayload(accessToken: $accessToken)
            : JWT::getPayloadFromJWT(token: $accessToken['access_token']);

        if (null !== $resolvedAccessToken) {
            $accessToken['access_token'] = $resolvedAccessToken;
        }
        if (null === $content) {
            return parent::getUserInformation(accessToken: $accessToken, extraParameters: $extraParameters);
        }

        $response = $this->getUserResponse();
        $response->setData(data: $content);
        $response->setResourceOwner(resourceOwner: $this);
        $response->setOAuthToken(token: new OAuthToken(accessToken: $accessToken));

        return $response;
    }

    public function getAuthorizationUrl($redirectUri, array $extraParameters = []): string
    {
        if (!$this->featureChecker->isServiceEnabled(service: 'openid')) {
            $message = 'Openid is not enabled';
            $this->logger->error(message: $message);

            throw new AuthenticationException(message: $message);
        }

        switch ($this->getInstanceName()) {
            case 'pe':
            case 'parlons-energies':
                $extraParameters = array_merge($extraParameters, [
                    'acr_values' => 'sesameEDF',
                ]);

                break;

            default:
                break;
        }

        return parent::getAuthorizationUrl(redirectUri: $redirectUri, extraParameters: $extraParameters);
    }

    /**
     * @param array{access_token?: string, id_token?: string, ...} $accessToken
     */
    public function resolveAccessToken(array $accessToken): ?string
    {
        $tokenField = $this->getTokenField(accessToken: $accessToken);

        return null !== $tokenField ? $accessToken[$tokenField] : null;
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions(resolver: $resolver);
        $scope = $this->getScope();

        match ($this->getInstanceName()) {
            'carpentras', 'catp', 'debatpenly', 'debateauidf', 'debatdsf',
            'participer-debat-lithium', 'participer-debat-gravelines',
            'participer-debat-fessenheim', 'participer-debat-bugey',
            'participer-debat-fos', 'rte-cndp', 'pngmdr', 'newlceo-cndp', 'cern-cndp' => $resolver
                ->setDefaults(defaults: [
                    'state' => null,
                    'csrf' => true,
                    'scope' => $scope,
                ])
                ->setRequired(optionNames: 'logout_url'),
            'pe', 'parlons-energies' => $resolver
                ->setDefaults(defaults: [
                    'scope' => $scope,
                    'state' => null,
                    'csrf' => true,
                    'nonce' => $this->generateNonce(),
                ])
                ->setRequired(optionNames: 'logout_url'),
            default => $resolver
                ->setDefaults(defaults: [
                    'scope' => $scope,
                ])
                ->setRequired(optionNames: 'logout_url'),
        };
    }

    protected function doGetTokenRequest($url, array $parameters = []): ResponseInterface
    {
        $headers = [];

        $parameters['client_id'] = $this->options['client_id'];
        $parameters['client_secret'] = $this->options['client_secret'];

        if ($this->isUsingAuthorizationHeaderToGetAccessToken()) {
            $headers['Authorization']
                = 'Basic '
                . base64_encode(string: $this->options['client_id'] . ':' . $this->options['client_secret']);
            unset($parameters['client_id'], $parameters['client_secret']);
        }

        return $this->httpRequest(
            url: $url,
            content: http_build_query(data: $parameters, numeric_prefix: '', arg_separator: '&', encoding_type: \PHP_QUERY_RFC3986),
            headers: $headers
        );
    }

    private function getInstanceName(): string
    {
        if (!$this->instanceName) {
            $this->instanceName = EnvHelper::get(key: 'SYMFONY_INSTANCE_NAME');
        }

        return $this->instanceName;
    }

    /**
     * @param array{access_token?: string, id_token?: string, ...} $accessToken
     */
    private function getTokenField(array $accessToken): ?string
    {
        $tokenFields = match ($this->getInstanceName()) {
            'catp', 'cd59' => ['id_token', 'access_token'],
            default => ['access_token', 'id_token'],
        };

        foreach ($tokenFields as $tokenField) {
            if (isset($accessToken[$tokenField])) {
                return $tokenField;
            }
        }

        return null;
    }

    private function generateNonce(): string
    {
        return md5(string: microtime(as_float: true) . uniqid(prefix: '', more_entropy: true));
    }

    /**
     * @param array{access_token?: string, id_token?: string, ...} $accessToken
     *
     * @return null|array<string, null|scalar>
     */
    private function resolveTokenPayload(array $accessToken): ?array
    {
        $content = $this->decodeJwtPayload(token: $accessToken['access_token'] ?? null);
        $idTokenPayload = $this->decodeJwtPayload(token: $accessToken['id_token'] ?? null);

        if (null === $idTokenPayload) {
            return $content;
        }

        return $this->mergeMissingClaims(content: $content, fallbackClaims: $idTokenPayload);
    }

    /**
     * @return null|array<string, null|scalar>
     */
    private function decodeJwtPayload(?string $token): ?array
    {
        if (null === $token || '' === $token) {
            return null;
        }

        return JWT::getPayloadFromJWT(token: $token);
    }

    /**
     * @param null|array<string, null|scalar> $content
     * @param array<string, null|scalar>      $fallbackClaims
     *
     * @return array<string, null|scalar>
     */
    private function mergeMissingClaims(?array $content, array $fallbackClaims): array
    {
        $mergedClaims = $content ?? [];

        foreach ($fallbackClaims as $claim => $value) {
            if (!\array_key_exists(key: $claim, array: $mergedClaims) || null === $mergedClaims[$claim] || '' === $mergedClaims[$claim]) {
                $mergedClaims[$claim] = $value;
            }
        }

        return $mergedClaims;
    }
}
