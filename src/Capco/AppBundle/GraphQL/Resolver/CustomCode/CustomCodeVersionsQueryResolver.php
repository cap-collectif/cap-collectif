<?php

namespace Capco\AppBundle\GraphQL\Resolver\CustomCode;

use Capco\AppBundle\Service\CustomCodeVersioningService;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class CustomCodeVersionsQueryResolver implements QueryInterface
{
    public function __construct(private readonly CustomCodeVersioningService $customCodeVersioning) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function __invoke(Argument $argument): array
    {
        return $this->customCodeVersioning->getVersionMetadataPage(
            keyname: $argument->offsetGet(offset: 'keyname'),
            limit: $argument->offsetGet(offset: 'limit') ?? CustomCodeVersioningService::DEFAULT_VERSIONS_LIMIT,
            offset: $argument->offsetGet(offset: 'offset') ?? 0
        );
    }
}
