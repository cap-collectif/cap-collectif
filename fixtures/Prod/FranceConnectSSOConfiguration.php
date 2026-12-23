<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SSO\FranceConnectSSOConfiguration;

return (static function (): Generator {
    yield 'franceConnect' => static function (PlatformFixtures $fixtures): Generator {
        $franceConnectSSOConfiguration = new FranceConnectSSOConfiguration();

        yield $franceConnectSSOConfiguration;
        $franceConnectSSOConfiguration->setId(id: 'franceConnect');
        $franceConnectSSOConfiguration->setName(name: 'France Connect');
        $franceConnectSSOConfiguration->setEnabled(enabled: false);
        $franceConnectSSOConfiguration->setAuthorizationUrl(authorizationUrl: '/api/v1/authorize');
        $franceConnectSSOConfiguration->setAccessTokenUrl(accessTokenUrl: '/api/v1/token');
        $franceConnectSSOConfiguration->setUserInfoUrl(userInfoUrl: '/api/v1/userinfo');
        $franceConnectSSOConfiguration->setLogoutUrl(logoutUrl: '/api/v1/logout');
    };
})();
