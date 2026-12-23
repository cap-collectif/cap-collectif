<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationSocialNetworks;

return (static function (): Generator {
    yield 'organizationSocialNetworks1' => static function (PlatformFixtures $fixtures): Generator {
        $organizationSocialNetworks = new OrganizationSocialNetworks();

        yield $organizationSocialNetworks;
        $organizationSocialNetworks->setOrganization(organization: $fixtures->getReference(name: 'organization1', class: Organization::class));
        $organizationSocialNetworks->setWebPageUrl(webPageUrl: 'https://www.cc-parthenay-gatine.fr/');
        $organizationSocialNetworks->setTwitterUrl(twitterUrl: 'https://twitter.com/ParthenayGatine');
    };

    yield 'organizationSocialNetworks2' => static function (PlatformFixtures $fixtures): Generator {
        $organizationSocialNetworks = new OrganizationSocialNetworks();

        yield $organizationSocialNetworks;
        $organizationSocialNetworks->setOrganization(organization: $fixtures->getReference(name: 'organization2', class: Organization::class));
        $organizationSocialNetworks->setWebPageUrl(webPageUrl: 'https://www.ipcc.ch/');
        $organizationSocialNetworks->setTwitterUrl(twitterUrl: 'https://twitter.com/IPCC_ch');
    };
})();
