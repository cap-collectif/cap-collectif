<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SSO\FacebookSSOConfiguration;

return (static function (): Generator {
    yield 'facebook' => static function (PlatformFixtures $fixtures): Generator {
        $facebookSSOConfiguration = new FacebookSSOConfiguration();

        yield $facebookSSOConfiguration;
        $facebookSSOConfiguration->setId(id: 'facebook');
        $facebookSSOConfiguration->setName(name: 'Facebook');
        $facebookSSOConfiguration->setEnabled(enabled: false);
        $facebookSSOConfiguration->setClientId(clientId: $fixtures->parameters->get(name: 'default_facebook_client_id'));
        $facebookSSOConfiguration->setSecret(secret: $fixtures->parameters->get(name: 'default_facebook_secret'));
        $facebookSSOConfiguration->setSsoType(ssoType: 'facebook');
    };
})();
