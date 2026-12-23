<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'priorModerationEmailForm' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'priorModerationEmailForm');
        $proposalForm->setTitle(title: 'Formulaire de pétition modérée Cypress');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'priorModerationEmailStep', class: CollectStep::class));
        $proposalForm->setObjectType(objectType: 'petition');
        $proposalForm->setUsingDescription(usingDescription: false);
        $proposalForm->setReference(reference: 9998);
    };

    yield 'priorModerationForm' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'priorModerationForm');
        $proposalForm->setTitle(title: 'Formulaire de modération Cypress');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'priorModerationStep', class: CollectStep::class));
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setReference(reference: 9999);
    };

    yield 'proposalform1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm1');
        $proposalForm->setTitle(title: 'Collecte des propositions pour le budget 2016 de la Ville de Rennes');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration1', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setProposalInAZoneRequired(proposalInAZoneRequired: true);
        $proposalForm->setZoomMap(zoomMap: 12);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Rennes","short_name":"Rennes","types":["locality", "political"]},{"long_name":"Bretagne","short_name":"Bretagne","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Rennes,France","geometry":{"location":{"lat":48.117266,"lng":-1.6777926},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setReference(reference: 1);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire4', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm2');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 2');
        $proposalForm->setDescription(description: 'Formulaire de collect fermé avec des réseaux sociaux');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep2', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration2', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 2);
        $proposalForm->setUsingWebPage(usingWebPage: true);
        $proposalForm->setUsingTwitter(usingTwitter: true);
        $proposalForm->setUsingFacebook(usingFacebook: true);
    };

    yield 'proposalform3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm3');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 3');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep3', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration3', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setReference(reference: 3);
    };

    yield 'proposalform4' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm4');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 4');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep4', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration4', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 4);
    };

    yield 'proposalform5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm5');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 5');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep5', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration5', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 5);
    };

    yield 'proposalform6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm6');
        $proposalForm->setTitle(title: 'Formulaire du dépôt fermé');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep6', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration6', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 6);
    };

    yield 'proposalform7' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm7');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 7');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep7', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration7', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 7);
    };

    yield 'proposalform8' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm8');
        $proposalForm->setTitle(title: 'Formulaire de la collecte 8');
        $proposalForm->setDescription(description: 'Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep8', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration8', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 8);
    };

    yield 'proposalFormVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormVote');
        $proposalForm->setTitle(title: 'Collecte des propositions de vote pour le budget 2016 de la Ville de Rennes');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepWithVote', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration9', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setReference(reference: 666);
    };

    yield 'proposalFormVoteClassement' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormVoteClassement');
        $proposalForm->setTitle(title: 'Collecte des propositions à classer');
        $proposalForm->setDescription(description: 'En haut, en bas, à droite, à gauche…');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepVoteClassement', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration10', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setUsingThemes(usingThemes: false);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: false);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setReference(reference: 1337);
    };

    yield 'proposalform9' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm9');
        $proposalForm->setTitle(title: 'Collecte des propositions pour le budget 2018 de la Ville de La Force');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep9', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration11', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setProposalInAZoneRequired(proposalInAZoneRequired: true);
        $proposalForm->setZoomMap(zoomMap: 12);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"La Force","short_name":"La Force","types":["locality", "political"]},{"long_name":"Nouvelle-Aquitaine","short_name":"Nouvelle-Aquitaine","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"La Force,France","geometry":{"location":{"lat":44.8672479,"lng": 0.376642},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setReference(reference: 1980);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire6', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform10' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform10');
        $proposalForm->setTitle(title: 'Qui ? Quoi ? Comment conquerir le monde ?');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep10', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration12', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 1664);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire7', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform11' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform11');
        $proposalForm->setTitle(title: 'CapcoBeer ?');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep11', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration13', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 86);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire8', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform12' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform12');
        $proposalForm->setTitle(title: 'Collect des propositions');
        $proposalForm->setSlug(slug: 'collect-des-propositions');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep12', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration14', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 111);
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire9', class: Questionnaire::class));
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform13' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform13');
        $proposalForm->setTitle(title: 'Formulaire attaché à aucun projet');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 112);
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform14' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalForm14');
        $proposalForm->setTitle(title: 'Poser une question');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectQuestionVoteAvecClassement', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfiguration15', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre question');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Pourquoi cette question ?');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setProposalInAZoneRequired(proposalInAZoneRequired: false);
        $proposalForm->setReference(reference: 113);
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
        $proposalForm->setObjectType(objectType: 'question');
    };

    yield 'proposalform15' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform15');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepWithQuestions', class: CollectStep::class));
        $proposalForm->setTitle(title: 'Formulaire attaché à une étape de collecte avec questions');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 114);
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform16' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform16');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepWithQuestionsToTrash', class: CollectStep::class));
        $proposalForm->setTitle(title: 'Formulaire attaché à une étape de collecte avec questions qui va etre jetee');
        $proposalForm->setDescription(description: '<p>Nesciunt atque delectus occaecati nobis. Ipsa harum et eos.</p>');
        $proposalForm->setTitleHelpText(titleHelpText: 'Choisissez un titre pour votre proposition');
        $proposalForm->setThemeHelpText(themeHelpText: 'Sélectionnez un thème');
        $proposalForm->setDistrictHelpText(districtHelpText: 'Sélectionnez une zone géographique');
        $proposalForm->setDescriptionHelpText(descriptionHelpText: 'Décrivez votre proposition');
        $proposalForm->setCategoryHelpText(categoryHelpText: 'Sélectionnez une catégorie.');
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: false);
        $proposalForm->setUsingIllustration(usingIllustration: false);
        $proposalForm->setUsingSummary(usingSummary: false);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setReference(reference: 115);
        $proposalForm->setAllowAknowledge(allowAknowledge: true);
    };

    yield 'proposalform17' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalform17');
        $proposalForm->setTitle(title: 'Ils ne servent que des pintes ?');
        $proposalForm->setDescription(description: 'J\'en veux une ! Vous en avez déjà une à moitié pleine !');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstep13', class: CollectStep::class));
        $proposalForm->setEvaluationForm(evaluationForm: $fixtures->getReference(name: 'questionnaire11', class: Questionnaire::class));
        $proposalForm->setAnalysisConfiguration(analysisConfiguration: $fixtures->getReference(name: 'analysisConfiguration1', class: AnalysisConfiguration::class));
        $proposalForm->setReference(reference: 17);
    };

    yield 'proposalformIdf' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformIdf');
        $proposalForm->setTitle(title: 'Formulaire du budget participatif de l\'Idf');
        $proposalForm->setDescription(description: 'Avec un saut conditionel et oui rien que ça.');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepIdf', class: CollectStep::class));
        $proposalForm->setAnalysisConfiguration(analysisConfiguration: $fixtures->getReference(name: 'analysisConfigurationIdf', class: AnalysisConfiguration::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfigurationIDF', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 18);
        $proposalForm->setUsingThemes(usingThemes: false);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setZoomMap(zoomMap: 9);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Paris","short_name":"Paris","types":["locality", "political"]},{"long_name":"Ile-de-France","short_name":"Ile-de-France","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Paris,France","geometry":{"location":{"lat":48.8499198,"lng":2.6370411},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setAddressHelpText(addressHelpText: 'Précisez l\'adresse principale où sera mis en oeuvre votre projet');
    };

    yield 'proposalformCorona' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformCorona');
        $proposalForm->setTitle(title: 'Appel à proposition COVID-19');
        $proposalForm->setDescription(description: 'Déposez vos propositions pour se soutenir en cette période de confinement et de maladie');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepCorona', class: CollectStep::class));
        $proposalForm->setReference(reference: 19);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setCanContact(canContact: true);
    };

    yield 'proposalformExport' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformExport');
        $proposalForm->setTitle(title: 'Appel à l\'aide pour les exports');
        $proposalForm->setDescription(description: 'on désespère alors on rajoute des fixtures et tests');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepExport', class: CollectStep::class));
        $proposalForm->setReference(reference: 20);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setCanContact(canContact: true);
    };

    yield 'proposalformCafetier' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformCafetier');
        $proposalForm->setTitle(title: 'Formulaire du financement participatif des cafetiers');
        $proposalForm->setDescription(description: 'Avec un tipsmeee');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepCafetier', class: CollectStep::class));
        $proposalForm->setReference(reference: 21);
        $proposalForm->setUsingThemes(usingThemes: false);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setIsMapViewEnabled(isMapViewEnabled: true);
        $proposalForm->setUsingCategories(usingCategories: false);
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setObjectType(objectType: 'proposal');
        $proposalForm->setZoomMap(zoomMap: 9);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Paris","short_name":"Paris","types":["locality", "political"]},{"long_name":"Ile-de-France","short_name":"Ile-de-France","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Paris,France","geometry":{"location":{"lat":48.8499198,"lng":2.6370411},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setAddressHelpText(addressHelpText: 'Précisez l\'adresse de votre café');
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormNotificationConfigurationCafetier', class: ProposalFormNotificationConfiguration::class));
    };

    yield 'proposalformIdfBP3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalformIdfBP3');
        $proposalForm->setTitle(title: 'Formulaire du budget participatif 3 de l\'Idf');
        $proposalForm->setDescription(description: 'Whesh le BP3 c\'est le feu');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepIdf3', class: CollectStep::class));
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setUsingDistrict(usingDistrict: false);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setDistrictMandatory(districtMandatory: false);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setIsMapViewEnabled(isMapViewEnabled: true);
        $proposalForm->setZoomMap(zoomMap: 9);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Paris","short_name":"Paris","types":["locality", "political"]},{"long_name":"Ile-de-France","short_name":"Ile-de-France","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Paris,France","geometry":{"location":{"lat":48.8499198,"lng":2.6370411},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setReference(reference: 22);
        $proposalForm->setAddressHelpText(addressHelpText: 'Précisez l\'adresse principale où sera mis en oeuvre votre projet');
        $proposalForm->setUsingWebPage(usingWebPage: true);
        $proposalForm->setUsingTwitter(usingTwitter: true);
        $proposalForm->setUsingFacebook(usingFacebook: true);
        $proposalForm->setUsingInstagram(usingInstagram: true);
        $proposalForm->setUsingYoutube(usingYoutube: true);
        $proposalForm->setUsingLinkedIn(usingLinkedIn: true);
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'proposalFormProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormProjectWithOwner');
        $proposalForm->setTitle(title: 'Formulaire du project avec administrateurs de projets');
        $proposalForm->setDescription(description: 'Je suis une belle description');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepProjectWithOwner', class: CollectStep::class));
        $proposalForm->setReference(reference: 23);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormProjectWithOwnerNotificationConfiguration', class: ProposalFormNotificationConfiguration::class));
    };

    yield 'proposalFormStepClosedIdfBP3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormStepClosedIdfBP3');
        $proposalForm->setTitle(title: 'Formulaire du budget participatif 3 de l\'Idf sur étape fermée');
        $proposalForm->setDescription(description: 'Whesh le BP3 c\'est de l\'eau');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepClosedIdf3', class: CollectStep::class));
        $proposalForm->setUsingThemes(usingThemes: true);
        $proposalForm->setUsingAddress(usingAddress: true);
        $proposalForm->setUsingDistrict(usingDistrict: true);
        $proposalForm->setUsingDescription(usingDescription: true);
        $proposalForm->setUsingIllustration(usingIllustration: true);
        $proposalForm->setUsingCategories(usingCategories: true);
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setDistrictMandatory(districtMandatory: true);
        $proposalForm->setThemeMandatory(themeMandatory: false);
        $proposalForm->setDescriptionMandatory(descriptionMandatory: true);
        $proposalForm->setCategoryMandatory(categoryMandatory: true);
        $proposalForm->setZoomMap(zoomMap: 9);
        $proposalForm->setMapCenter(mapCenter: '[{"address_components":[{"long_name":"Paris","short_name":"Paris","types":["locality", "political"]},{"long_name":"Ile-de-France","short_name":"Ile-de-France","types":["administrative_area_level_1","political"]},{"long_name":"France","short_name":"FR","types":["country","political"]}],"formatted_address":"Paris,France","geometry":{"location":{"lat":48.8499198,"lng":2.6370411},"location_type":"APPROXIMATE"},"types":["locality","political"]}]');
        $proposalForm->setReference(reference: 24);
        $proposalForm->setAddressHelpText(addressHelpText: 'Précisez l\'adresse principale où sera mis en oeuvre votre projet');
        $proposalForm->setUsingWebPage(usingWebPage: true);
        $proposalForm->setUsingTwitter(usingTwitter: true);
        $proposalForm->setUsingFacebook(usingFacebook: true);
        $proposalForm->setUsingInstagram(usingInstagram: true);
        $proposalForm->setUsingYoutube(usingYoutube: true);
        $proposalForm->setUsingLinkedIn(usingLinkedIn: false);
    };

    yield 'proposalFormWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormWithOwner');
        $proposalForm->setTitle(title: 'Formulaire avec propriétaire');
        $proposalForm->setDescription(description: 'J\'appartiens à userTheo');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $proposalForm->setReference(reference: 25);
    };

    yield 'proposalFormPhoneRequired' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormPhoneRequired');
        $proposalForm->setTitle(title: 'Formulaire avec propriétaire SMS condition requise');
        $proposalForm->setDescription(description: 'form lié à une étape avec une condition requise SMS');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectSPhoneVerifRequire', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 26);
    };

    yield 'proposalFormSmsVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormSmsVote');
        $proposalForm->setTitle(title: 'Formulaire vote par sms');
        $proposalForm->setDescription(description: 'form lié à une étape avec vote par sms');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepSmsVoteIdf3', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 27);
        $proposalForm->setUsingCategories(usingCategories: true);
    };

    yield 'proposalFormOrgaAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormOrgaAdmin');
        $proposalForm->setTitle(title: 'Formulaire organisation crée par un admin');
        $proposalForm->setDescription(description: 'Formulaire appartenant à une organisation crée par un admin');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepOrga', class: CollectStep::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $proposalForm->setReference(reference: 28);
    };

    yield 'proposalFormOrgaMember' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormOrgaMember');
        $proposalForm->setTitle(title: 'Formulaire organisation crée par un membre');
        $proposalForm->setDescription(description: 'Formulaire appartenant à une organisation crée par un membre');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'ChristopheCassou', class: User::class));
        $proposalForm->setReference(reference: 29);
    };

    yield 'proposalFormOrgaMember2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormOrgaMember2');
        $proposalForm->setTitle(title: 'Formulaire organisation crée par valérie masson delmotte');
        $proposalForm->setDescription(description: 'Formulaire appartenant à une organisation crée par un membre');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectstepOrga2', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $proposalForm->setReference(reference: 30);
        $proposalForm->setUsingAddress(usingAddress: true);
    };

    yield 'proposalFormArchiving' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormArchiving');
        $proposalForm->setTitle(title: 'Formulaire qui contient des propositions archivées');
        $proposalForm->setDescription(description: 'Formulaire qui contient des propositions archivées');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepProposalArchiving', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 31);
    };

    yield 'proposalFormWorkflowVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormWorkflowVote');
        $proposalForm->setTitle(title: 'Formulaire parcours vote');
        $proposalForm->setDescription(description: 'Formulaire parcours vote');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowVote', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 32);
    };

    yield 'proposalFormWorkflowVote2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormWorkflowVote2');
        $proposalForm->setTitle(title: 'Formulaire parcours vote min 2 max 2');
        $proposalForm->setDescription(description: 'Formulaire parcours vote min 2 max 2');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowVote2', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 33);
    };

    yield 'proposalFormWorkflowCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormWorkflowCollectVote');
        $proposalForm->setTitle(title: 'Formulaire parcours vote dépôt min 3 max 5');
        $proposalForm->setDescription(description: 'Formulaire parcours vote dépôt min 3 max 5');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepWorkflowCollectVote', class: CollectStep::class));
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 34);
    };

    yield 'pfEmailingCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'pfEmailingCollectVote');
        $proposalForm->setTitle(title: 'Dépôt emailing (vote)');
        $proposalForm->setDescription(description: '<p>Dépôt emailing (vote)</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepVoteEmailing', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormCollectVote', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 255);
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
    };

    yield 'pfEmailingCollectNoVote' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'pfEmailingCollectNoVote');
        $proposalForm->setTitle(title: 'Dépôt emailing (no vote)');
        $proposalForm->setDescription(description: '<p>Dépôt emailing (no vote)</p>');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepNoVoteEmailing', class: CollectStep::class));
        $proposalForm->setNotificationsConfiguration(configuration: $fixtures->getReference(name: 'proposalFormCollectNoVote', class: ProposalFormNotificationConfiguration::class));
        $proposalForm->setReference(reference: 256);
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
    };

    yield 'proposalFormPetitionThreshold' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormPetitionThreshold');
        $proposalForm->setTitle(title: 'Formulaire de dépôt des pétitions');
        $proposalForm->setDescription(description: 'Formulaire de dépôt des pétitions');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepPetitionThreshold', class: CollectStep::class));
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setObjectType(objectType: 'proposal');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 35);
    };

    yield 'proposalFormPetitionClosed' => static function (PlatformFixtures $fixtures): Generator {
        $proposalForm = new ProposalForm();

        yield $proposalForm;
        $proposalForm->setId(id: 'proposalFormPetitionClosed');
        $proposalForm->setTitle(title: 'Formulaire de dépôt des pétitions (étape terminée)');
        $proposalForm->setDescription(description: 'Formulaire de dépôt des pétitions (étape terminée)');
        $proposalForm->setStep(step: $fixtures->getReference(name: 'collectStepPetitionClosed', class: CollectStep::class));
        $proposalForm->setUsingSummary(usingSummary: true);
        $proposalForm->setObjectType(objectType: 'proposal');
        $proposalForm->setOwner(owner: $fixtures->getReference(name: 'user1', class: Owner::class));
        $proposalForm->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $proposalForm->setReference(reference: 36);
    };
})();
