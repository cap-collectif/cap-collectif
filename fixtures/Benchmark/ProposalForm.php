<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\CollectStep;

return (static function (): Generator {
    yield 'proposalForm1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm1');
        $proposalForm->setTitle(title: 'Le grand débat');
        $proposalForm->setSlug(slug: 'le-grand-debat');
        $proposalForm->setDescription(description: $fixtures->faker->text(100));
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration1', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setUsingAddress(usingAddress: false);
        $proposalForm->setProposalInAZoneRequired(proposalInAZoneRequired: false);
        $proposalForm->setZoomMap(zoomMap: 12);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Rennes","short_name":"Rennes","types":["locality", "political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Rennes,France","geometry":{"location":{"lat":48.117266,"lng":-1.6777926},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setReference(reference: 1);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire1', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };
})();
