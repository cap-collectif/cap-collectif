<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Mutation\Event\AbstractEventMutation;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\EventVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddEventMutation extends AbstractEventMutation
{
    use MutationTrait;

    public function __construct(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        FormFactoryInterface $formFactory,
        Indexer $indexer,
        Publisher $publisher,
        AuthorizationCheckerInterface $authorizationChecker,
        TranslatorInterface $translator,
        private readonly SettableOwnerResolver $settableOwnerResolver,
    ) {
        parent::__construct(
            em: $em,
            globalIdResolver: $globalIdResolver,
            formFactory: $formFactory,
            indexer: $indexer,
            publisher: $publisher,
            authorizationChecker: $authorizationChecker,
            translator: $translator
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        try {
            self::checkCustomCode(values: $values, viewer: $viewer);
            self::checkDates(values: $values);
            self::checkRegistrationTypes(values: $values);
            $event = new Event();
            $event->setOwner(
                owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
            );
            $event->setCreator(creator: $viewer);
            $author = $this->getAuthor(values: $values, viewer: $viewer);
            $event->setAuthor(author: $author);
            LocaleUtils::indexTranslations(values: $values);
            $this->setProjects(event: $event, viewer: $viewer, values: $values);
            $this->setSteps(event: $event, viewer: $viewer, values: $values);
            $this->setDistricts(arguments: $values);

            if ($viewer->isOnlyUser() && !$viewer->isOrganizationMember()) {
                $event->setReview(review: new EventReview());
            }
            $this->submitEventFormData(event: $event, values: $values, formFactory: $this->formFactory);
        } catch (UserError $error) {
            return [
                'eventEdge' => null,
                'userErrors' => [['message' => $error->getMessage()]],
            ];
        }

        try {
            $this->em->persist($event);
            $this->em->flush();
        } catch (DriverException $e) {
            throw new UserError(message: $e->getMessage());
        }

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $event), identifier: $event->getId());
        $this->indexer->finishBulk();
        if (!$viewer->isProjectAdmin() && !$viewer->isOrganizationMember()) {
            $this->publisher->publish(
                messageType: 'event.create',
                message: new Message(
                    body: json_encode(value: [
                        'eventId' => $event->getId(),
                    ])
                )
            );
        }

        $edge = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: 0), node: $event);

        return ['eventEdge' => $edge, 'userErrors' => []];
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(EventVoter::CREATE, new Event());
    }
}
