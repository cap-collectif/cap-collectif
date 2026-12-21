<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventComment;
use Capco\AppBundle\Entity\EventRegistration;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\Entity\HighlightedEvent;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\EventRegistrationRepository;
use Capco\AppBundle\Repository\HighlightedContentRepository;
use Capco\AppBundle\Security\EventVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteEventMutation extends BaseDeleteMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly Indexer $indexer,
        private readonly Publisher $publisher,
        private readonly EventRegistrationRepository $registration,
        MediaProvider $mediaProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly HighlightedContentRepository $highlightedContentRepository
    ) {
        parent::__construct(em: $em, mediaProvider: $mediaProvider);
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $id = $input->offsetGet(offset: 'eventId');

        /** @var Event $event */
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        $owner = $event->getOwner();

        $eventParticipants = $this->registration->getAllParticipantsInEvent(event: $event);
        $eventMedia = $event->getMedia();
        if ($eventMedia) {
            $this->removeMedia(media: $eventMedia);
        }
        if ($event->getReview()) {
            $this->em
                ->createQueryBuilder()
                ->delete(delete: EventReview::class, alias: 'er')
                ->andWhere('er.id = :id')
                ->setParameter(key: 'id', value: $event->getReview()->getId())
                ->getQuery()
                ->getResult()
            ;
        }
        $event->softDelete();
        $this->em
            ->createQueryBuilder()
            ->delete(delete: EventRegistration::class, alias: 'er')
            ->andWhere('er.event = :event')
            ->setParameter(key: 'event', value: $event)
            ->getQuery()
            ->getResult()
        ;

        $this->em
            ->createQueryBuilder()
            ->delete(delete: EventComment::class, alias: 'ec')
            ->andWhere('ec.Event = :event')
            ->setParameter(key: 'event', value: $event)
            ->getQuery()
            ->getResult()
        ;

        if ($owner) {
            $event->setOwner(owner: $owner);
        }

        $highlightedContents = $this->highlightedContentRepository->findAll();
        foreach ($highlightedContents as $highlightedContent) {
            if (
                $highlightedContent instanceof HighlightedEvent
                && $highlightedContent->getEvent()->getId() === $event->getId()
            ) {
                $this->em->remove($highlightedContent);
            }
        }
        $this->em->flush();

        $this->indexer->index(entityFQN: Event::class, identifier: $event->getId());
        $this->indexer->finishBulk();

        if (!$viewer->isProjectAdmin() && !$viewer->isOrganizationMember()) {
            $this->publisher->publish(
                messageType: 'event.delete',
                message: new Message(
                    body: json_encode(value: [
                        'eventId' => $event->getId(),
                        'eventParticipants' => $eventParticipants,
                    ])
                )
            );
        }

        return [
            'event' => $event,
            'deletedEventId' => $id,
        ];
    }

    public function isGranted(string $eventId, User $viewer): bool
    {
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $eventId, userOrAnon: $viewer);

        if (!$event) {
            return false;
        }

        return $this->authorizationChecker->isGranted(EventVoter::DELETE, $event);
    }
}
