<?php

namespace Capco\AppBundle\GraphQL\Resolver\SSO;

use Capco\AppBundle\Repository\FranceConnectSSOConfigurationRepository;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class FranceConnectAllowedDataResolver implements QueryInterface
{
    public function __construct(
        private readonly FranceConnectSSOConfigurationRepository $configurationRepository
    ) {}

    public function __invoke(): array
    {
        $fc = $this->configurationRepository->find(id: 'franceConnect');
        $allowedData = $fc->getAllowedData();

        $mappedValues = [];

        foreach (array_keys(array: array_filter(array: $allowedData)) as $key => $value) {
            $mappedValues[$key] = \strtoupper(string: $value);
        }

        return $mappedValues;
    }
}
