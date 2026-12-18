<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;

final class HomepageParticipationItemsResolver implements QueryInterface
{
    public function __construct(
        private readonly QueryEventsResolver $events,
        private readonly ProposalRepository $proposals,
        private readonly SectionResolver $sections,
    ) {}

    /** @return null|array{nodes: list<Proposal>, step: null|CollectStep}|ConnectionInterface */
    public function __invoke(Section $section, string $type, ?User $viewer = null): array|ConnectionInterface|null
    {
        if ($section->getType() !== $type || !$this->sections->isDisplayable(section: $section)) {
            return null;
        }

        $limit = $section->getNbObjects() ?: 4;
        if ('events' === $type) {
            // Match the Twig homepage: keep events that have no translation in the current locale.
            return $this->events->getEventsConnection(args: new Argument(rawArguments: [
                'first' => $limit,
                'isFuture' => true,
            ]));
        }

        $step = $section->getStep();
        if ($step instanceof CollectStep && !$step->canDisplay(user: $viewer)) {
            return null;
        }

        $proposals = $step instanceof CollectStep
            ? $this->proposals->getLastByStep(limit: $limit, offset: 0, step: $step)
            : $this->proposals->getLast(limit: $limit, offset: 0);

        return [
            'nodes' => array_values(array: array_filter(
                array: $proposals,
                callback: static fn ($proposal) => $proposal->viewerCanSee($viewer)
            )),
            'step' => $step instanceof CollectStep ? $step : null,
        ];
    }
}
