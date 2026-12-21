<?php

namespace Capco\AppBundle\Mailer\SenderEmailDomains;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\Entity\SenderEmailDomain;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\Process\Process;

/**
 * @deprecated
 * @see MailjetClientV2
 */
class MailjetClient
{
    final public const BASE_URL = 'https://api.mailjet.com/v3/REST/';

    // https://documentation.mailjet.com/hc/fr/articles/360048398994-Statut-des-emails-explication-de-toutes-les-m%C3%A9triques-
    final public const STATUS_SENT = 'sent';
    final public const STATUS_OPENED = 'opened';
    final public const STATUS_CLICKED = 'clicked';
    final public const STATUS_QUEUED = 'queued';

    public Client $client;

    public function __construct(
        private readonly string $publicKey,
        private readonly string $privateKey
    ) {
        $this->client = new Client();
    }

    /**
     * @return array<string, SenderEmailDomain>
     */
    public function getSenderEmailDomains(): array
    {
        $data = json_decode(json: $this->get(endPoint: 'dns')->getBody())->Data;
        $senderEmailDomains = [];
        foreach ($data as $datum) {
            $senderEmailDomain = self::senderEmailDomainFromData(data: $datum);
            $senderEmailDomains[$senderEmailDomain->getValue()] = $senderEmailDomain;
        }

        return $senderEmailDomains;
    }

    public function createSenderDomain(SenderEmailDomain $domain): SenderEmailDomain
    {
        $mailjetDomain = $this->getSenderEmailDomain(domain: $domain->getValue());

        // if domain already exists on mailjet
        if ($mailjetDomain) {
            $domain->setSpfValidation(spfValidation: $mailjetDomain->getSpfValidation());
            $domain->setDkimValidation(dkimValidation: $mailjetDomain->getDkimValidation());
            $domain->setTxtKey(txtKey: $mailjetDomain->getTxtKey());
            $domain->setTxtValue(txtValue: $mailjetDomain->getTxtValue());
            $domain->setTxtValidation(
                txtValidation: self::isTxtValid(
                    key: $mailjetDomain->getTxtKey(),
                    value: $mailjetDomain->getTxtValue()
                )
            );

            return $domain;
        }

        $this->post(endPoint: 'sender', data: [
            'Email' => self::getEmailRegexFromDomain(domain: $domain->getValue()),
        ]);

        return $domain;
    }

    public function getSenderEmailDomain(string $domain): ?SenderEmailDomain
    {
        try {
            return self::senderEmailDomainFromData(
                data: json_decode(json: $this->get(endPoint: "dns/{$domain}")->getBody())->Data[0]
            );
        } catch (\Exception $exception) {
            if (404 === $exception->getCode()) {
                return null;
            }

            throw $exception;
        }
    }

    public function get(string $endPoint): ResponseInterface
    {
        return $this->client->get(uri: self::BASE_URL . $endPoint, options: [
            'auth' => $this->getAuth(),
            'headers' => [
                'content-type' => 'application/json',
            ],
        ]);
    }

    public function post(string $endPoint, array $data = []): ResponseInterface
    {
        return $this->client->post(uri: self::BASE_URL . $endPoint, options: [
            'auth' => $this->getAuth(),
            'headers' => [
                'content-type' => 'application/json',
            ],
            'body' => json_encode(value: $data),
        ]);
    }

    public static function senderEmailDomainFromData(object $data): SenderEmailDomain
    {
        return (new SenderEmailDomain())
            ->setValue(value: $data->Domain)
            ->setService(service: ExternalServiceConfiguration::MAILER_MAILJET)
            ->setSpfValidation(spfValidation: 'OK' === $data->SPFStatus)
            ->setDkimValidation(dkimValidation: 'OK' === $data->DKIMStatus)
            ->setTxtKey(txtKey: $data->OwnerShipTokenRecordName)
            ->setTxtValue(txtValue: $data->OwnerShipToken)
            ->setTxtValidation(
                txtValidation: self::isTxtValid(
                    key: $data->OwnerShipTokenRecordName,
                    value: $data->OwnerShipToken
                )
            )
        ;
    }

    /**
     * @return array{string, string}
     */
    private function getAuth(): array
    {
        return [$this->publicKey, $this->privateKey];
    }

    private static function isTxtValid(string $key, string $value): bool
    {
        $process = new Process(command: ['dig', '-t', 'txt', $key, '+short']);
        $process->run();

        return $process->isSuccessful() && str_contains(haystack: $process->getOutput(), needle: $value);
    }

    private static function getEmailRegexFromDomain(string $domain): string
    {
        return '*@' . $domain;
    }
}
