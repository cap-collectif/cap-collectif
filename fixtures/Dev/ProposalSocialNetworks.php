<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSocialNetworks;

return (static function (): Generator {
    yield 'proposalSocialNetworks1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSocialNetworks = new ProposalSocialNetworks();

        yield $proposalSocialNetworks;
        $proposalSocialNetworks->setProposal(proposal: $fixtures->getReference(name: 'propositionAvecDesRs', class: Proposal::class));
        $proposalSocialNetworks->setWebPageUrl(webPageUrl: 'https://www.iledefrance.fr/');
        $proposalSocialNetworks->setTwitterUrl(twitterUrl: 'https://twitter.com/iledefrance');
        $proposalSocialNetworks->setInstagramUrl(instagramUrl: 'https://www.instagram.com/iledefrance/');
        $proposalSocialNetworks->setLinkedInUrl(linkedInUrl: 'https://www.linkedin.com/company/region-ile-de-france');
        $proposalSocialNetworks->setFacebookUrl(facebookUrl: 'https://www.facebook.com/RegionIledeFrance');
        $proposalSocialNetworks->setYoutubeUrl(youtubeUrl: 'https://www.youtube.com/RegionIledeFrance');
    };

    yield 'proposalSocialNetworks3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalSocialNetworks = new ProposalSocialNetworks();

        yield $proposalSocialNetworks;
        $proposalSocialNetworks->setProposal(proposal: $fixtures->getReference(name: 'proposalAvecDesRsAModifier', class: Proposal::class));
        $proposalSocialNetworks->setWebPageUrl(webPageUrl: 'https://theuselessweb.com/');
    };
})();
