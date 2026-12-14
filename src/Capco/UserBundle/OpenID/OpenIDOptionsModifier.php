<?php

namespace Capco\UserBundle\OpenID;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;

class OpenIDOptionsModifier implements OptionsModifierInterface
{
    final public const REDIS_CACHE_KEY = 'SSOConfiguration';

    public function __construct(
        protected Oauth2SSOConfigurationRepository $oauthSsoConfigurationRepository,
        protected RedisCache $redisCache,
        protected Manager $toggleManager,
        protected string $env,
    ) {}

    public static function getCacheKey(string $environment, string $resourceOwnerName = 'openid'): string
    {
        return self::REDIS_CACHE_KEY . ' - ' . $environment . ' - ' . $resourceOwnerName;
    }

    public function modifyOptions(array $options, ResourceOwnerInterface $resourceOwner): array
    {
        $ssoConfigurationCachedItem = $this->redisCache->getItem(
            key: self::getCacheKey(environment: $this->env, resourceOwnerName: $resourceOwner->getName())
        );

        if (!$ssoConfigurationCachedItem->isHit()) {
            $newSsoConfiguration = $this->oauthSsoConfigurationRepository->findOneBy(criteria: [
                'enabled' => true,
            ]);

            if (!$newSsoConfiguration) {
                $ssoConfigurationCachedItem
                    ->set(value: $options)
                    ->expiresAfter(time: $this->redisCache::ONE_MINUTE)
                ;
            } else {
                $ssoConfigurationCachedItem
                    ->set(value: [
                        'client_id' => $newSsoConfiguration->getClientId(),
                        'client_secret' => $newSsoConfiguration->getSecret(),
                        'access_token_url' => $newSsoConfiguration->getAccessTokenUrl(),
                        'authorization_url' => $newSsoConfiguration->getAuthorizationUrl(),
                        'infos_url' => $newSsoConfiguration->getUserInfoUrl(),
                        'logout_url' => $newSsoConfiguration->getLogoutUrl(),
                    ])
                    ->expiresAfter(time: $this->redisCache::ONE_DAY)
                ;
            }

            $this->redisCache->save(item: $ssoConfigurationCachedItem);
        }

        return array_merge($options, $ssoConfigurationCachedItem->get());
    }
}
