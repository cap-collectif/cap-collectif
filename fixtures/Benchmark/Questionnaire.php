<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NotificationsConfiguration\QuestionnaireNotificationConfiguration;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;

return (static function (): Generator {
    yield 'questionnaire1' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaire = new Questionnaire();

        yield $questionnaire;
        $questionnaire->setId(id: 'questionnaire1');
        $questionnaire->setTitle(title: 'questionnaire-1');
        $questionnaire->setSlug(slug: 'questionnaire-1');
        $questionnaire->setDescription(description: $fixtures->faker->text(100));
        $questionnaire->setStep(step: $fixtures->getReference(name: 'questionnaireStep1', class: QuestionnaireStep::class));
        $questionnaire->setMultipleRepliesAllowed(multipleRepliesAllowed: true);
        $questionnaire->setAnonymousAllowed(anonymousAllowed: true);
        $questionnaire->setNotificationsConfiguration(notificationsConfiguration: $fixtures->getReference(name: 'benchmarkQuestionnaireNotifications', class: QuestionnaireNotificationConfiguration::class));
    };

    yield 'benchmarkQuestionnaireNotifications' => static function (PlatformFixtures $fixtures): Generator {
        $questionnaireNotificationConfiguration = new QuestionnaireNotificationConfiguration();

        yield $questionnaireNotificationConfiguration;
        $questionnaireNotificationConfiguration->setId(id: 2);
    };
})();
