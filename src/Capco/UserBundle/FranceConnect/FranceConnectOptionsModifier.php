<?php

namespace Capco\UserBundle\FranceConnect;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Repository\FranceConnectSSOConfigurationRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Hwi\OptionsModifierInterface;
use HWI\Bundle\OAuthBundle\OAuth\ResourceOwnerInterface;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

class FranceConnectOptionsModifier implements OptionsModifierInterface
{
    final public const REDIS_FRANCE_CONNECT_TOKENS_CACHE_KEY = 'FranceConnect_tokens';
    final public const SESSION_FRANCE_CONNECT_STATE_KEY = 'FranceConnect_state';
    final public const FRANCE_CONNECT_CONNECTION_MAX_TIME = 20;
    protected const REDIS_CACHE_KEY = 'FranceConnectSSOConfiguration';

    public function __construct(
        protected FranceConnectSSOConfigurationRepository $repository,
        protected RedisCache $redisCache,
        protected Manager $toggleManager,
        protected SessionInterface $session
    ) {}

    public function getAllowedData(): array
    {
        if (!$this->toggleManager->isActive(name: 'login_franceconnect')) {
            return [];
        }

        $fc = $this->repository->find(id: 'franceConnect');

        return array_keys(array: array_filter(array: $fc->getAllowedData()));
    }

    public function modifyOptions(array $options, ResourceOwnerInterface $resourceOwner): array
    {
        if (!$this->toggleManager->isActive(name: 'login_franceconnect')) {
            return $options;
        }

        if (!$this->session->isStarted()) {
            $this->session->start();
        }

        $state = $this->session->get(name: self::SESSION_FRANCE_CONNECT_STATE_KEY);

        if (empty($state)) {
            $state = $this->generateRandomValue();

            $this->session->set(name: self::SESSION_FRANCE_CONNECT_STATE_KEY, value: $state);

            /** * @var CacheItem $fcTokens  */
            $fcTokens = $this->redisCache->getItem(key: self::REDIS_FRANCE_CONNECT_TOKENS_CACHE_KEY . '-' . $this->session->getId());

            if (!$fcTokens->isHit()) {
                $nonce = $this->generateRandomValue();

                $fcTokens
                    ->set(value: ['nonce' => $nonce, 'state' => $state])
                    ->expiresAfter(time: $this->redisCache::ONE_MINUTE * self::FRANCE_CONNECT_CONNECTION_MAX_TIME)
                ;
                $this->redisCache->save(item: $fcTokens);
            }
        }

        /** * @var CacheItem $ssoConfigurationCachedItem  */
        $ssoConfigurationCachedItem = $this->redisCache->getItem(
            key: self::REDIS_CACHE_KEY . '-' . $this->session->getId()
        );

        if (!$ssoConfigurationCachedItem->isHit()) {
            $newSsoConfiguration = $this->repository->findOneBy(criteria: [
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
                        'use_authorization_to_get_token' => !$newSsoConfiguration->isUseV2(),
                    ])
                    ->expiresAfter(time: $this->redisCache::ONE_DAY)
                ;
            }
            $this->redisCache->save(item: $ssoConfigurationCachedItem);
        }

        return array_merge($options, $ssoConfigurationCachedItem->get());
    }

    protected function generateRandomValue(): string
    {
        return md5(string: microtime(as_float: true) . uniqid(prefix: '', more_entropy: true));
    }
}
