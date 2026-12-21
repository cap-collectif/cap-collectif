<?php

namespace Capco\UserBundle\Security\Service;

use Capco\UserBundle\Entity\UserType;
use Capco\UserBundle\Repository\UserTypeRepository;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;

/**
 * Class CapebUserFilter.
 */
class CapebUserFilter
{
    final public const COLLABORATOR_LABEL = 'C';
    final public const ELECTED_LABEL = 'E';

    private readonly Client $client;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly UserTypeRepository $userTypeRepository,
        private readonly ?string $url
    ) {
        $this->client = new Client();
    }

    public function getUserType(string $username): ?UserType
    {
        if (!$this->url) {
            return null;
        }

        try {
            $response = $this->client->post(uri: $this->url, options: [
                'headers' => [
                    'Content-Type' => 'application/xml',
                ],
                'auth' => [
                    getenv(name: 'SYMFONY_CAPCAPEB_CAS_USER'),
                    getenv(name: 'SYMFONY_CAPCAPEB_CAS_PASSWORD'),
                ],
                'verify' => false, // deactivate ssl verification because server certificate not valid put it true otherwise
                'body' => '<IdentificationRequest>
                              <login>' . $username . '</login>
                          </IdentificationRequest>',
            ]);

            $attributes = json_decode(json: json_encode(value: simplexml_load_string(data: $response->getBody()->getContents())), associative: true);
            if (!\array_key_exists(key: 'role', array: $attributes)) {
                return null;
            }
            $userRole = $attributes['role'];
            if (self::COLLABORATOR_LABEL === $userRole) {
                return $this->userTypeRepository->findOneBySlug(slug: 'collaborateur');
            }
            if (self::ELECTED_LABEL === $userRole) {
                return $this->userTypeRepository->findOneBySlug(slug: 'elu');
            }

            $this->logger->error(message: 'Cas user "' . $username . '" has not authorized role : ' . $userRole);

            return null;
        } catch (ClientException|ClientExceptionInterface|RedirectionExceptionInterface|ServerExceptionInterface|TransportException $exception) {
            $this->logger->error(message: 'Cas user "' . $username . '" api request failed');
            $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());

            return null;
        }
    }
}
