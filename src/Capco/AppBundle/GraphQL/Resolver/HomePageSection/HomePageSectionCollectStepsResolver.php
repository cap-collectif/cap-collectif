<?php

namespace Capco\AppBundle\GraphQL\Resolver\HomePageSection;

use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Repository\CollectStepRepository;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

/**
 * The collect steps a proposals section can highlight: every enabled one.
 */
class HomePageSectionCollectStepsResolver implements QueryInterface
{
    public function __construct(
        private readonly CollectStepRepository $collectStepRepository
    ) {}

    /**
     * @return array<CollectStep>
     */
    public function __invoke(): array
    {
        return array_values(array: array_filter(
            array: $this->collectStepRepository->findBy(criteria: ['isEnabled' => true]),
            callback: static fn (object $step): bool => $step instanceof CollectStep
        ));
    }
}
