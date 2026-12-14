<?php

namespace Capco\AppBundle\Mailer\SendInBlue;

use GuzzleHttp\Client;
use SendinBlue\Client\Api\ContactsApi as SendInBlueApi;
use SendinBlue\Client\Api\TransactionalEmailsApi;
use SendinBlue\Client\Configuration;

class ContactsApi
{
    private readonly Configuration $credentials;
    private static ?SendInBlueApi $apiInstance = null;
    private static ?TransactionalEmailsApi $transactionalEmailsApi = null;

    public function __construct(string $sendinblueApiKey)
    {
        $this->credentials = Configuration::getDefaultConfiguration()->setApiKey(
            apiKeyIdentifier: 'api-key',
            key: $sendinblueApiKey
        );
    }

    public function getCredentials(): Configuration
    {
        return $this->credentials;
    }

    public function getSendInBlueApi(): SendInBlueApi
    {
        if (null === self::$apiInstance) {
            self::$apiInstance = new SendInBlueApi(client: new Client(), config: $this->credentials);
        }

        return self::$apiInstance;
    }

    public function getTransactionalEmailApi(): TransactionalEmailsApi
    {
        if (null == self::$transactionalEmailsApi) {
            self::$transactionalEmailsApi = new TransactionalEmailsApi(
                client: new Client(),
                config: $this->credentials
            );
        }

        return self::$transactionalEmailsApi;
    }
}
