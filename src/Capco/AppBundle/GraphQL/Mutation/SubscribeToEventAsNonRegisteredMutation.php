<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventRegistration;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\EventRegistrationRepository;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class SubscribeToEventAsNonRegisteredMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EventRegistrationRepository $eventRegistrationRepository,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestGuesserInterface $requestGuesser
    ) {}

    public function __invoke(Arg $input, $viewer): array
    {
        $this->formatInput(input: $input);
        $eventId = $input->offsetGet(offset: 'eventId');
        $isPrivate = $input->offsetGet(offset: 'private') ?? false;

        /** @var Event $event */
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $eventId, userOrAnon: $viewer);
        if (!$event) {
            throw new BadRequestHttpException(message: "Not valid event id {$eventId}");
        }
        $email = $input->offsetGet(offset: 'email');
        $username = $input->offsetGet(offset: 'username');

        $eventRegistration = $this->eventRegistrationRepository->getOneByUserEmailAndEvent(
            email: $email,
            event: $event
        );
        if ($eventRegistration) {
            throw new UserError(message: 'User is already registered for this event.');
        }
        if ($event->isRegistrationComplete()) {
            throw new UserError(message: 'Event is complete');
        }
        $eventRegistration = new EventRegistration(event: $event);
        $eventRegistration
            ->setUsername(username: $username)
            ->setPrivate(private: $isPrivate)
            ->setIpAddress($this->requestGuesser->getClientIp())
            ->setEmail($email)
            ->setConfirmed(true)
        ;

        $this->entityManager->persist($eventRegistration);
        $this->entityManager->flush();

        return [
            'event' => $event,
        ];
    }
}
