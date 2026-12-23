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
        $franceConnectSSOConfiguration->setEnabled(enabled: true);
        $franceConnectSSOConfiguration->setClientId(clientId: $fixtures->parameters->get(name: 'default_france_connect_client_id'));
        $franceConnectSSOConfiguration->setSecret(secret: $fixtures->parameters->get(name: 'default_france_connect_client_secret'));
        $franceConnectSSOConfiguration->setAuthorizationUrl(authorizationUrl: 'https://fcp.integ01.dev-franceconnect.fr/api/v1/authorize');
        $franceConnectSSOConfiguration->setAccessTokenUrl(accessTokenUrl: 'https://fcp.integ01.dev-franceconnect.fr/api/v1/token');
        $franceConnectSSOConfiguration->setUserInfoUrl(userInfoUrl: 'https://fcp.integ01.dev-franceconnect.fr/api/v1/userinfo');
        $franceConnectSSOConfiguration->setLogoutUrl(logoutUrl: 'https://fcp.integ01.dev-franceconnect.fr/api/v1/logout');
        $franceConnectSSOConfiguration->setEnvironment(environment: 'TESTING');
        $franceConnectSSOConfiguration->setSsoType(ssoType: 'franceconnect');
    };
})();
