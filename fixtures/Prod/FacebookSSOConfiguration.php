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
    };
})();
