<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\GraphQL\Mutation\Event\AbstractEventMutation;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\EventVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;

class ChangeEventMutation extends AbstractEventMutation
{
    use MutationTrait;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        try {
            self::checkCustomCode(values: $values, viewer: $viewer);
            $event = $this->getEvent(globalId: $values['id'], viewer: $viewer);
            unset($values['id']);
            $this->setAuthor(event: $event, values: $values, viewer: $viewer);
            LocaleUtils::indexTranslations(values: $values);
            $this->setProjects(event: $event, viewer: $viewer, values: $values);
            $this->setSteps(event: $event, viewer: $viewer, values: $values);
            $this->setDistricts(arguments: $values);
            unset($values['projects']);
        } catch (UserError $error) {
            return [
                'eventEdge' => null,
                'userErrors' => [['message' => $error->getMessage()]],
            ];
        }

        // a user want to edit his refused event
        if (
            !$viewer->isAdmin()
            && EventReviewStatusType::REFUSED === $event->getStatus()
            && $event->getReview()
        ) {
            $event->getReview()->setStatus(status: EventReviewStatusType::AWAITING);
        }

        $this->submitEventFormData(event: $event, values: $values, formFactory: $this->formFactory);

        $this->em->flush();

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $event), identifier: $event->getId());
        $this->indexer->finishBulk();

        if (!$viewer->isProjectAdmin() && !$viewer->isOrganizationMember()) {
            $this->publisher->publish(
                messageType: 'event.update',
                message: new Message(
                    body: json_encode(value: [
                        'eventId' => $event->getId(),
                    ])
                )
            );
        }

        return ['event' => $event, 'userErrors' => []];
    }

    public function isGranted(string $eventId, User $viewer): bool
    {
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $eventId, userOrAnon: $viewer);

        if (!$event) {
            return false;
        }

        return $this->authorizationChecker->isGranted(EventVoter::EDIT, $event);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function setAuthor(Event $event, array $values, User $viewer): void
    {
        $author = $event->getAuthor();

        if ($viewer->isAdmin() && isset($values['author']) && !empty($values['author'])) {
            $author = $this->getAuthor(values: $values, viewer: $viewer);
        }

        $event->setAuthor(author: $author);
    }
}
