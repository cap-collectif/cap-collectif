<?php

declare(strict_types=1);

namespace Capco\UserBundle\Facebook;

use Capco\UserBundle\Hwi\FeatureChecker;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use Http\Client\Common\HttpMethodsClientInterface;
use HWI\Bundle\OAuthBundle\OAuth\RequestDataStorageInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwner\GenericOAuth2ResourceOwner;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\OAuth\State\State;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\HttpUtils;

class FacebookResourceOwner extends GenericOAuth2ResourceOwner
{
    protected $paths = [
        'identifier' => 'id',
        'nickname' => 'name',
        'firstname' => 'first_name',
        'lastname' => 'last_name',
        'realname' => 'name',
        'email' => 'email',
        'profilepicture' => 'picture.data.url',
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
        OptionsModifierInterface $optionsModifier,
        private readonly FeatureChecker $featureChecker,
        private ?LoggerInterface $logger = null
    ) {
        $this->httpClient = $hwiHttpClient;
        $this->httpUtils = $httpUtils;
        $this->name = $name;
        $this->storage = $hwiStorage;

        $options = $optionsModifier->modifyOptions(options: $options, resourceOwner: $this);
        if (!empty($options['paths'])) {
            $this->addPaths(paths: $options['paths']);
        }
        unset($options['paths']);

        if (!empty($options['options'])) {
            $options += $options['options'];
            unset($options['options']);
        }
        unset($options['options']);

        // Resolve merged options
        $resolver = new OptionsResolver();
        $this->configureOptions(resolver: $resolver);
        $this->options = $resolver->resolve(options: $options);

        $this->state = new State(parameters: $this->options['state'] ?: null);

        $this->configure();
        parent::__construct(httpClient: $hwiHttpClient, httpUtils: $httpUtils, options: $options, name: $name, storage: $hwiStorage);
    }

    public function getUserInformation(array $accessToken, array $extraParameters = []): UserResponseInterface
    {
        if ($this->options['appsecret_proof']) {
            $extraParameters['appsecret_proof'] = hash_hmac(algo: 'sha256', data: (string) $accessToken['access_token'], key: (string) $this->options['client_secret']);
        }

        $this->logger->debug(message: 'Get user information from Facebook.', context: ['extra_parameters' => $extraParameters]);

        return parent::getUserInformation(accessToken: $accessToken, extraParameters: $extraParameters);
    }

    /**
     * @param mixed $redirectUri
     */
    public function getAuthorizationUrl($redirectUri, array $extraParameters = []): string
    {
        if (!$this->featureChecker->isServiceEnabled(service: 'facebook')) {
            throw new AuthenticationException(message: 'Facebook is not enabled');
        }

        $extraOptions = [];
        if (isset($this->options['display'])) {
            $extraOptions['display'] = $this->options['display'];
        }

        if (isset($this->options['auth_type'])) {
            $extraOptions['auth_type'] = $this->options['auth_type'];
        }

        $this->logger->debug(message: 'Redirect user to Facebook authorization URL.', context: ['redirect_uri' => $redirectUri, 'extra_parameters' => $extraParameters]);

        return parent::getAuthorizationUrl(redirectUri: $redirectUri, extraParameters: array_merge($extraOptions, $extraParameters));
    }

    /**
     * @param mixed $redirectUri
     */
    public function getAccessToken(Request $request, $redirectUri, array $extraParameters = []): array
    {
        $parameters = [];
        if ($request->query->has(key: 'fb_source')) {
            $parameters['fb_source'] = $request->query->get(key: 'fb_source');
        }

        if ($request->query->has(key: 'fb_appcenter')) {
            $parameters['fb_appcenter'] = $request->query->get(key: 'fb_appcenter');
        }

        $this->logger->debug(message: 'Get access token from Facebook.', context: ['redirect_uri' => $redirectUri, 'extra_parameters' => $extraParameters]);

        return parent::getAccessToken(request: $request, redirectUri: $this->normalizeUrl(url: $redirectUri, parameters: $parameters), extraParameters: $extraParameters);
    }

    /**
     * @param mixed $token
     */
    public function revokeToken($token): bool
    {
        $parameters = [
            'client_id' => $this->options['client_id'],
            'client_secret' => $this->options['client_secret'],
        ];

        $response = $this->httpRequest(url: $this->normalizeUrl(url: $this->options['revoke_token_url'], parameters: ['access_token' => $token]), content: $parameters, headers: [], method: 'DELETE');

        return 200 === $response->getStatusCode();
    }

    protected function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions(resolver: $resolver);

        $resolver->setDefaults(defaults: [
            'authorization_url' => 'https://www.facebook.com/v8.0/dialog/oauth',
            'access_token_url' => 'https://graph.facebook.com/v8.0/oauth/access_token',
            'revoke_token_url' => 'https://graph.facebook.com/v8.0/me/permissions',
            'infos_url' => 'https://graph.facebook.com/v8.0/me?fields=id,first_name,last_name,name,email,picture.type(large)',
            'use_commas_in_scope' => true,
            'display' => null,
            'auth_type' => null,
            'appsecret_proof' => false,
        ]);

        $resolver
            ->setAllowedValues(option: 'display', allowedValues: ['page', 'popup', 'touch', null]) // @link https://developers.facebook.com/docs/reference/dialogs/#display
            ->setAllowedValues(option: 'auth_type', allowedValues: ['rerequest', null]) // @link https://developers.facebook.com/docs/reference/javascript/FB.login/
            ->setAllowedTypes(option: 'appsecret_proof', allowedTypes: 'bool') // @link https://developers.facebook.com/docs/graph-api/securing-requests
        ;
    }
}
