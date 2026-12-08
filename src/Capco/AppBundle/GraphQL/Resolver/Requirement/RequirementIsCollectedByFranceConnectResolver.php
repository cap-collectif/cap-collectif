<?php

namespace Capco\AppBundle\GraphQL\Resolver\Requirement;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Enum\FranceConnectAllowedData;
use Capco\AppBundle\GraphQL\Resolver\SSO\FranceConnectAllowedDataResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class RequirementIsCollectedByFranceConnectResolver implements QueryInterface
{
    final public const MAP = [
        FranceConnectAllowedData::GIVEN_NAME => Requirement::FIRSTNAME,
        FranceConnectAllowedData::FAMILY_NAME => Requirement::LASTNAME,
        FranceConnectAllowedData::BIRTHDATE => Requirement::DATE_OF_BIRTH,
        FranceConnectAllowedData::EMAIL => Requirement::EMAIL_VERIFIED,
    ];

    public function __construct(
        private readonly Manager $manager,
        private readonly FranceConnectAllowedDataResolver $franceConnectAllowedDataResolver
    ) {}

    public function __invoke(Requirement $requirement, ?User $viewer = null): bool
    {
        if (!$this->manager->isActive(Manager::login_franceconnect)) {
            return false;
        }

        $requirementType = $requirement->getType();

        if (!\in_array($requirementType, array_values(self::MAP))) {
            return false;
        }

        $collectedData = $this->franceConnectAllowedDataResolver->__invoke();

        $collectedDataFormatted = [];
        foreach ($collectedData as $data) {
            if (self::MAP[$data] ?? null) {
                $collectedDataFormatted[] = self::MAP[$data];
            }
        }

        $configured = \in_array($requirementType, $collectedDataFormatted, true);
        if (!$viewer) {
            return $configured;
        }

        $claim = strtolower((string) array_search($requirementType, self::MAP, true));

        return $configured && null !== $viewer->getFranceConnectId()
            && \in_array($claim, $viewer->getFranceConnectData(), true)
            && match ($requirementType) {
                Requirement::FIRSTNAME => (bool) $viewer->getFirstname(),
                Requirement::LASTNAME => (bool) $viewer->getLastname(),
                Requirement::DATE_OF_BIRTH => null !== $viewer->getDateOfBirth(),
                Requirement::EMAIL_VERIFIED => (bool) $viewer->getEmail(),
                default => false,
            };
    }
}
