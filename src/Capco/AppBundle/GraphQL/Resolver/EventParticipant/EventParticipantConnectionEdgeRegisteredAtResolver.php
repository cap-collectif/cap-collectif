<?php

namespace Capco\AppBundle\GraphQL\Resolver\EventParticipant;

use Capco\AppBundle\Entity\EventRegistration;
use Capco\AppBundle\Repository\EventRegistrationRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

class EventParticipantConnectionEdgeRegisteredAtResolver implements QueryInterface
{
    public function __construct(
        private readonly EventRegistrationRepository $eventRegistrationRepository
    ) {}

    public function __invoke(Edge $edge): ?\DateTime
    {
        if ($edge->getNode() instanceof EventRegistration) {
            return $edge->getNode()->getCreatedAt();
        }
        if ($edge->getNode() instanceof User) {
            $registration = $this->eventRegistrationRepository->getOneByUserAndEvent(
                user: $edge->getNode(),
                event: $edge->getNode()->registeredEvent
            );

            return $registration->getCreatedAt();
        }

        return null;
    }
}
