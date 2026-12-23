<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'proposalformBP' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformBP');
        $proposalForm->setTitle(title: 'Formulaire de dépôt des projets');
        $proposalForm->setDescription(description: 'Déposez votre projet pour le budget participatif');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepBP', class: CollectStep::class));
        $proposalForm->setUsingThemes(usingThemes: false);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setIsMapViewEnabled(isMapViewEnabled: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: false);
        $proposalForm->setObjectType(objectType: 'proposal');
        $proposalForm->setZoomMap(zoomMap: 12);
        $proposalForm->setMapCenter(mapCenter: '[{"formatted_address":"Toulouse, France","geometry":{"location":{"lat":43.6047,"lng":1.4442},"location_type":"APPROXIMATE"},"address_components":[{"long_name":"Toulouse","short_name":"Toulouse","types":["locality","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"types":["locality","political"]}]');
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfigurationBP', class: ProposalFormNotificationConfiguration::class));
    };

    yield 'qaProposalFormPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'qaProposalFormPetitionThreshold');
        $proposalForm->setTitle(title: 'Formulaire de dépôt des pétitions');
        $proposalForm->setDescription(description: 'Formulaire de dépôt des pétitions');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionThreshold', class: CollectStep::class));
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setObjectType(objectType: 'proposal');
    };

    yield 'qaProposalFormPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'qaProposalFormPetitionClosed');
        $proposalForm->setTitle(title: 'Formulaire de dépôt des pétitions (étape terminée)');
        $proposalForm->setDescription(description: 'Formulaire de dépôt des pétitions (étape terminée)');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'qaCollectStepPetitionClosed', class: CollectStep::class));
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setObjectType(objectType: 'proposal');
    };
})();
