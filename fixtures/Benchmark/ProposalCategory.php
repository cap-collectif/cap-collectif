<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\AvailableProposalCategoryColor;

return (static function (): Generator {
    yield 'pCategory1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Catégorie 1');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };

    yield 'pCategory2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory2');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Catégorie 2');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };

    yield 'pCategory3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Catégorie 3');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };

    yield 'pCategory4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory4');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Catégorie 4');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalForm1', class: ProposalForm::class));
    };
})();
