<?php

namespace Capco\UserBundle\OpenID\ExtraMapper;

use Capco\UserBundle\Entity\User;
use GuzzleHttp\Exception\InvalidArgumentException;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use Psr\Log\LoggerInterface;

class OccitanieExtraMapper
{
    protected User $user;
    protected array $userInfoData;
    protected LoggerInterface $logger;

    public function __invoke(
        User $user,
        UserResponseInterface $response,
        LoggerInterface $logger
    ): void {
        $this->user = $user;
        $this->logger = $logger;
        $this->userInfoData = $response->getData();
        $this->setBirthday();
        $this->setCity();
    }

    private function setBirthday(): void
    {
        $birthday = null;

        if (isset($this->userInfoData['birthday'])) {
            $birthday
                = \DateTime::createFromFormat(format: 'd/m/Y', datetime: $this->userInfoData['birthday']) ?: null;

            if ($birthday) {
                $birthday->setTime(hour: 0, minute: 0);
            }
        }

        $this->user->setDateOfBirth(dateOfBirth: $birthday);
    }

    /**
     * Data example from response:
     * "{"name":"Toulouse","code":"31555","departement":"31","coordinates":{"long":1.4383100000000002,"lat":43.60790065616799}}".
     */
    private function setCity(): void
    {
        $city = null;
        $zipCode = null;

        if (isset($this->userInfoData['city']) && !empty($this->userInfoData['city'])) {
            try {
                $cityFromResponse = \GuzzleHttp\json_decode(json: $this->userInfoData['city'], assoc: true);
            } catch (InvalidArgumentException $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
            }
            $city = $cityFromResponse['name'] ?? null;
            $zipCode = $cityFromResponse['code'] ?? null;
        }

        $this->user->setZipCode(zipCode: $zipCode);
        $this->user->setCity(city: $city);
    }
}
