<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;

return (static function (): Generator {
    yield 'ssoOauth2' => static function (PlatformFixtures $fixtures): Generator {
        $oauth2SSOConfiguration = new Oauth2SSOConfiguration();

        yield $oauth2SSOConfiguration;
        $oauth2SSOConfiguration->setId(id: 'ssoOauth2');
        $oauth2SSOConfiguration->setName(name: 'Oauth2');
        $oauth2SSOConfiguration->setEnabled(enabled: false);
        $oauth2SSOConfiguration->setDisconnectSsoOnLogout(disconnectSsoOnLogout: true);
        $oauth2SSOConfiguration->setSsoType(ssoType: 'oauth2');
        $oauth2SSOConfiguration->setClientId(clientId: $fixtures->parameters->get(name: 'default_oauth_client_id'));
        $oauth2SSOConfiguration->setSecret(secret: $fixtures->parameters->get(name: 'default_oauth_client_secret'));
        $oauth2SSOConfiguration->setAuthorizationUrl(authorizationUrl: $fixtures->parameters->get(name: 'default_oauth_authorization_url'));
        $oauth2SSOConfiguration->setAccessTokenUrl(accessTokenUrl: $fixtures->parameters->get(name: 'default_oauth_access_token_url'));
        $oauth2SSOConfiguration->setUserInfoUrl(userInfoUrl: $fixtures->parameters->get(name: 'default_oauth_access_user_info_url'));
        $oauth2SSOConfiguration->setLogoutUrl(logoutUrl: $fixtures->parameters->get(name: 'default_oauth_logout_url'));
        $oauth2SSOConfiguration->setProfileUrl(profileUrl: $fixtures->parameters->get(name: 'default_oauth_profile_url'));
    };
})();
