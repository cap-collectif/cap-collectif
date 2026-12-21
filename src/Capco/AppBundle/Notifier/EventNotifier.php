<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\GraphQL\Resolver\Event\EventUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Event\EventCreateAdminMessage;
use Capco\AppBundle\Mailer\Message\Event\EventDeleteAdminMessage;
use Capco\AppBundle\Mailer\Message\Event\EventDeleteMessage;
use Capco\AppBundle\Mailer\Message\Event\EventEditAdminMessage;
use Capco\AppBundle\Mailer\Message\Event\EventReviewApprovedMessage;
use Capco\AppBundle\Mailer\Message\Event\EventReviewRefusedMessage;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\RouterInterface;

class EventNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        private readonly EventUrlResolver $eventUrlResolver,
        RouterInterface $router,
        private readonly EventRepository $eventRepository,
        LocaleResolver $localeResolver,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
        $this->siteParams = $siteParams;
    }

    public function onCreate(Event $event): bool
    {
        $url = $this->eventUrlResolver->__invoke(event: $event, isAdminUrl: true);
        $urlExcerpt = substr(string: $url, offset: 0, length: 21);
        $urlExcerpt .= '…';

        return $this->mailer->createAndSendMessage(type: EventCreateAdminMessage::class, element: $event, params: [
            'eventURL' => $url,
            'username' => 'admin',
            'eventURLExcerpt' => $urlExcerpt,
        ]);
    }

    public function onUpdate(Event $event): bool
    {
        $url = $this->eventUrlResolver->__invoke(event: $event, isAdminUrl: true);
        $urlExcerpt = substr(string: $url, offset: 0, length: 21);
        $urlExcerpt .= '…';

        return $this->mailer->createAndSendMessage(type: EventEditAdminMessage::class, element: $event, params: [
            'eventURL' => $url,
            'username' => 'admin',
            'eventURLExcerpt' => $urlExcerpt,
        ]);
    }

    /**
     * @param array<string, mixed> $event
     *
     * @return array<string, bool>
     */
    public function onDelete(array $event): array
    {
        $eventParticipants = $event['eventParticipants'] ?? null;
        $filters = $this->entityManager->getFilters();
        if ($filters->isEnabled(name: 'softdeleted')) {
            $filters->disable(name: 'softdeleted');
        }

        /** @var Event $event */
        $event = $this->eventRepository->find(id: $event['eventId']);
        if (!$event) {
            throw new NotFoundHttpException(message: 'event not found');
        }
        $this->mailer->createAndSendMessage(type: EventDeleteAdminMessage::class, element: $event, params: [
            'username' => 'Admin',
        ]);
        $messages = [];

        if (!empty($eventParticipants)) {
            foreach ($eventParticipants as $participant) {
                $recipient = null;
                if (isset($participant['username']) && !empty($participant['username'])) {
                    $recipient = new User();
                    $recipient->setEmail(email: $participant['email']);
                    $recipient->setUsername(username: $participant['username']);
                } elseif (isset($participant['u_username']) && !empty($participant['u_username'])) {
                    $recipient = new User();
                    $recipient->setEmail(email: $participant['u_email']);
                    $recipient->setUsername(username: $participant['u_username']);
                }
                if ($recipient) {
                    $messages[$recipient->getUsername()] = $this->mailer->createAndSendMessage(
                        type: EventDeleteMessage::class,
                        element: $event,
                        params: [
                            'eventURL' => $this->eventUrlResolver->__invoke(event: $event),
                            'username' => $recipient->getUsername(),
                        ],
                        recipient: $recipient
                    );
                }
            }
        }

        return $messages;
    }

    public function onReview(Event $event): bool
    {
        if (!$event->getAuthor()) {
            throw new \RuntimeException(message: 'Event author cant be empty');
        }
        if (!$event->getReview()) {
            throw new \RuntimeException(message: 'Event review cant be empty');
        }
        $url = $this->eventUrlResolver->__invoke(event: $event);
        $urlExcerpt = substr(string: $url, offset: 0, length: 21);
        $urlExcerpt .= '…';
        if (EventReviewStatusType::APPROVED === $event->getReview()->getStatus()) {
            return $this->mailer->createAndSendMessage(
                type: EventReviewApprovedMessage::class,
                element: $event,
                params: ['eventURL' => $url, 'eventURLExcerpt' => $urlExcerpt],
                recipient: $event->getAuthor()
            );
        }

        return $this->mailer->createAndSendMessage(
            type: EventReviewRefusedMessage::class,
            element: $event,
            params: ['eventURL' => $url, 'eventURLExcerpt' => $urlExcerpt],
            recipient: $event->getAuthor()
        );
    }
}
