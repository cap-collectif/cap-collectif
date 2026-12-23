<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\ProposalForm;

return (static function (): Generator {
    yield 'district1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDistrict = new ProposalDistrict();

        yield $proposalDistrict;
        $proposalDistrict->setId(id: 'district1');
        $proposalDistrict->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };

    yield 'district2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalDistrict = new ProposalDistrict();

        yield $proposalDistrict;
        $proposalDistrict->setId(id: 'district2');
        $proposalDistrict->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };
})();
