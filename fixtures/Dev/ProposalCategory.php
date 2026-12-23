<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\AvailableProposalCategoryColor;
use Capco\AppBundle\Enum\AvailableProposalCategoryIcon;

return (static function (): Generator {
    yield 'pCategory1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Aménagement');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
    };

    yield 'pCategory2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory2');
        $proposalCategory->setName(name: 'Politique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform1', class: ProposalForm::class));
        $proposalCategory->setIcon(icon: AvailableProposalCategoryIcon::OFFICIAL_BUILDING);
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_EF5350);
    };

    yield 'pCategory3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Aménagement');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform3', class: ProposalForm::class));
    };

    yield 'pCategory4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory4');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Politique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform3', class: ProposalForm::class));
    };

    yield 'pCategory5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory5');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Ethnique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform9', class: ProposalForm::class));
    };

    yield 'pCategory6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory6');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Escalade');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
    };

    yield 'pCategory7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory7');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Water Polo');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
    };

    yield 'pCategory8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory8');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Escrime');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
    };

    yield 'pCategory9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategory9');
        $proposalCategory->setName(name: 'Test');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalform13', class: ProposalForm::class));
        $proposalCategory->setIcon(icon: AvailableProposalCategoryIcon::AGRICULTURE_MACHINE_TRACTOR);
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_1B5E20);
    };

    yield 'pCategoryIdf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryIdf1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Espaces verts et biodiversité');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
    };

    yield 'pCategoryIdf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryIdf2');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Propreté, prévention et gestion des déchets, économie circulaire');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
    };

    yield 'pCategoryIdf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryIdf3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Santé environnementale');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
    };

    yield 'pCategoryIdf4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryIdf4');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Vélo et mobilités propres');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
    };

    yield 'pCategoryIdf5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryIdf5');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Énergies renouvelables et efficacité énergétique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdf', class: ProposalForm::class));
    };

    yield 'pCategoryAssigned1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryAssigned1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'On veut des masques');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
    };

    yield 'pCategoryAssigned2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryAssigned2');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Théories du complot au cachot');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
    };

    yield 'pCategoryAssigned3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryAssigned3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Auto diagnostique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformCorona', class: ProposalForm::class));
    };

    yield 'pCategoryBp3Idf1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryBp3Idf1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Espaces verts et biodiversité');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
    };

    yield 'pCategoryBp3Idf2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryBp3Idf2');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Propreté, prévention et gestion des déchets, économie circulaire');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
    };

    yield 'pCategoryBp3Idf3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryBp3Idf3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Santé environnementale');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
    };

    yield 'pCategoryBp3Idf4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryBp3Idf4');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Vélo et mobilités propres');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
    };

    yield 'pCategoryBp3Idf5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategoryBp3Idf5');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_616161);
        $proposalCategory->setName(name: 'Énergies renouvelables et efficacité énergétique');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalformIdfBP3', class: ProposalForm::class));
    };

    yield 'pCategorySmsVote1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategorySmsVote1');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_B71C1C);
        $proposalCategory->setName(name: 'Categorie 1');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
    };

    yield 'pCategorySmsVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategorySmsVote2');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_0097A7);
        $proposalCategory->setName(name: 'Categorie 2');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
    };

    yield 'pCategorySmsVote3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalCategory = new ProposalCategory();

        yield $proposalCategory;
        $proposalCategory->setId(id: 'pCategorySmsVote3');
        $proposalCategory->setColor(color: AvailableProposalCategoryColor::COLOR_0097A7);
        $proposalCategory->setName(name: 'Categorie avec un nom plus long que la moyenne');
        $proposalCategory->setForm(form: $fixtures->getReference(name: 'proposalFormSmsVote', class: ProposalForm::class));
        $proposalCategory->setCategoryImage(categoryImage: $fixtures->getReference(name: 'CategoryImage16', class: CategoryImage::class));
    };
})();
