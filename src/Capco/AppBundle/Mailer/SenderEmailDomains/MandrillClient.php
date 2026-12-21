<?php

namespace Capco\AppBundle\Mailer\SenderEmailDomains;

use Capco\AppBundle\Entity\ExternalServiceConfiguration;
use Capco\AppBundle\Entity\SenderEmailDomain;
use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

class MandrillClient
{
    final public const BASE_URL = 'https://mandrillapp.com/api/1.0/';

    // https://mailchimp.com/developer/transactional/api/messages/get-message-info/
    final public const STATUS_SENT = 'sent';
    final public const STATUS_QUEUED = 'queued';

    public Client $client;

    public function __construct(
        private readonly string $key
    ) {
        $this->client = new Client();
    }

    /**
     * @return array<string, SenderEmailDomain>
     */
    public function getSenderEmailDomains(): array
    {
        $data = json_decode(json: $this->post(endPoint: 'senders/domains')->getBody());
        $senderEmailDomains = [];
        foreach ($data as $datum) {
            $senderEmailDomain = self::senderEmailDomainFromData(data: $datum);
            $senderEmailDomains[$senderEmailDomain->getValue()] = $senderEmailDomain;
        }

        return $senderEmailDomains;
    }

    public function getSenderEmailDomain(SenderEmailDomain $domain): ?SenderEmailDomain
    {
        $data = json_decode(
            json: $this->post(endPoint: 'senders/check-domain', data: ['domain' => $domain->getValue()])->getBody()
        );
        $serviceDomain = clone $domain;
        $serviceDomain
            ->setDkimValidation(dkimValidation: $data->dkim->valid)
            ->setSpfValidation(spfValidation: $data->spf->valid)
            ->setTxtKey(txtKey: 'mandrill_verify')
            ->setTxtValue(txtValue: $data->verify_txt_key)
            ->setTxtValidation(txtValidation: $data->valid_signing)
        ;

        return $serviceDomain;
    }

    public function createSenderDomain(SenderEmailDomain $domain): SenderEmailDomain
    {
        // when already existing, mandrill api send back the existing domain
        $mandrillDomain = self::senderEmailDomainFromData(
            data: json_decode(
                json: $this->post(endPoint: 'senders/add-domain', data: [
                    'domain' => $domain->getValue(),
                ])->getBody()
            )
        );

        $domain->setSpfValidation(spfValidation: $mandrillDomain->getSpfValidation());
        $domain->setDkimValidation(dkimValidation: $mandrillDomain->getDkimValidation());
        $domain->setTxtKey(txtKey: 'mandrill_verify');
        $domain->setTxtValue(txtValue: $mandrillDomain->getTxtValue());
        $domain->setTxtValidation(txtValidation: $mandrillDomain->getTxtValidation());

        return $domain;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function post(string $endPoint, array $data = []): ResponseInterface
    {
        $data['key'] = $this->getAuth();

        return $this->client->post(uri: self::BASE_URL . $endPoint, options: [
            'headers' => [
                'content-type' => 'application/json',
            ],
            'body' => json_encode(value: $data),
        ]);
    }

    public static function senderEmailDomainFromData(object $data): SenderEmailDomain
    {
        return (new SenderEmailDomain())
            ->setValue(value: $data->domain)
            ->setService(service: ExternalServiceConfiguration::MAILER_MANDRILL)
            ->setSpfValidation(spfValidation: $data->spf->valid)
            ->setDkimValidation(dkimValidation: $data->dkim->valid)
            ->setTxtKey(txtKey: 'mandrill_verify')
            ->setTxtValue(txtValue: $data->verify_txt_key)
            ->setTxtValidation(txtValidation: $data->valid_signing)
        ;
    }

    private function getAuth(): string
    {
        return $this->key;
    }
}
