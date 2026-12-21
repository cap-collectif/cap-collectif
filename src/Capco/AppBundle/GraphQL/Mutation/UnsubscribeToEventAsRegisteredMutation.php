<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\EventRegistrationRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UnsubscribeToEventAsRegisteredMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventRegistrationRepository $eventRegistrationRepository
    ) {}

    /**
     * @return array<string, Event>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $eventId = $input->offsetGet(offset: 'eventId');

        /** @var Event $event */
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $eventId, userOrAnon: $viewer);
        $registration = null;
        if ($event) {
            $registration = $this->eventRegistrationRepository->getOneByUserAndEvent(
                user: $viewer,
                event: $event
            );
        }
        if (!$registration) {
            throw new UserError(message: 'Event or user registration not found.');
        }

        $this->entityManager->remove($registration);
        $this->entityManager->flush();

        return [
            'event' => $event,
        ];
    }

    public function tryToUnsubscribeFromEventWithEmail(?Event $event, string $email): void
    {
        $registration = null;
        if ($event) {
            $registration = $this->eventRegistrationRepository->getOneByUserEmailAndEvent(
                email: $email,
                event: $event
            );
        }
        if (!$registration) {
            throw new UserError(message: 'Event or user registration not found.');
        }

        $this->entityManager->remove($registration);
        $this->entityManager->flush();
    }
}
