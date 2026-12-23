<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;

return (static function (): Generator {
    yield 'cas' => static function (PlatformFixtures $fixtures): Generator {
        $cASSSOConfiguration = new CASSSOConfiguration();

        yield $cASSSOConfiguration;
        $cASSSOConfiguration->setId(id: 'cas');
        $cASSSOConfiguration->setName(name: 'CAS');
        $cASSSOConfiguration->setEnabled(enabled: false);
        $cASSSOConfiguration->setCasVersion(casVersion: 2);
        $cASSSOConfiguration->setCasServerUrl(casServerUrl: 'https://fake.cap.co/cas');
        $cASSSOConfiguration->setCasCertificateFile(casCertificateFile: '../fixtures/files/face-cert.pem');
        $cASSSOConfiguration->setSsoType(ssoType: 'cas');
    };
})();
