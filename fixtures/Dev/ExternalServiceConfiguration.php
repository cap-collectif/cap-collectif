<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ExternalServiceConfiguration;

return (static function (): Generator {
    yield 'Mailer' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'mailer');
        $externalServiceConfiguration->setValue(value: 'mandrill');
    };

    yield 'TwilioSubAccountAuthToken' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'twilio_subaccount_auth_token');
        $externalServiceConfiguration->setValue(value: $fixtures->parameters->get(name: 'twilio_default_subaccount_token'));
    };

    yield 'TwilioSubAccountSid' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'twilio_subaccount_sid');
        $externalServiceConfiguration->setValue(value: $fixtures->parameters->get(name: 'twilio_default_subaccount_sid'));
    };

    yield 'TwilioVerifyServiceSid' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'twilio_verify_service_sid');
        $externalServiceConfiguration->setValue(value: $fixtures->parameters->get(name: 'twilio_default_verify_service_id'));
    };

    yield 'TwilioVerifyServiceName' => static function (PlatformFixtures $fixtures): Generator {
        $externalServiceConfiguration = new ExternalServiceConfiguration();

        yield $externalServiceConfiguration;
        $externalServiceConfiguration->setType(type: 'twilio_verify_service_name');
        $externalServiceConfiguration->setValue(value: 'test_dev_service');
    };
})();
