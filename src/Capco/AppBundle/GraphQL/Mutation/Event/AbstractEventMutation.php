<?php

namespace Capco\AppBundle\GraphQL\Mutation\Event;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Form\EventType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

abstract class AbstractEventMutation implements MutationInterface
{
    public function __construct(
        protected EntityManagerInterface $em,
        protected GlobalIdResolver $globalIdResolver,
        protected FormFactoryInterface $formFactory,
        protected Indexer $indexer,
        protected Publisher $publisher,
        protected AuthorizationCheckerInterface $authorizationChecker,
        protected TranslatorInterface $translator
    ) {}

    /**
     * @param array{'districts'?: array<int>, ...} $arguments
     */
    public function setDistricts(array &$arguments): void
    {
        if (empty($arguments['districts'])) {
            return;
        }

        $mappedValues = [];

        foreach ($arguments['districts'] as $key => $districtGlobalId) {
            $mappedValues[$key] = GlobalId::fromGlobalId(globalId: $districtGlobalId)['id'];
        }

        $arguments['districts'] = $mappedValues;
    }

    protected function getEvent(string $globalId, User $viewer): Event
    {
        $event = $this->globalIdResolver->resolve(uuidOrGlobalId: $globalId, userOrAnon: $viewer);
        if (!$event instanceof Event) {
            throw new UserError(message: 'No event matching id.');
        }

        return $event;
    }

    /**
     * @param array<string, mixed> $values
     */
    protected static function checkCustomCode(array $values, User $viewer): void
    {
        if (
            isset($values['customCode'])
            && !empty($values['customCode'])
            && !$viewer->isAdmin()
            && !$viewer->isProjectAdmin()
        ) {
            throw new UserError(message: 'You are not authorized to add customCode field.');
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function checkDates(array $values): void
    {
        if (
            isset($values['startAt'])
            && !empty($values['startAt'])
            && isset($values['endAt'])
            && !empty($values['endAt'])
            && new \DateTime(datetime: $values['startAt']) > new \DateTime(datetime: $values['endAt'])
        ) {
            throw new UserError(message: $this->translator->trans(id: 'event-before-date-error'));
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function checkRegistrationTypes(array $values): void
    {
        if (isset($values['guestListEnabled']) && !empty($values['guestListEnabled'])) {
            foreach ($values['translations'] as $translation) {
                if (isset($translation['link']) && !empty($translation['link'])) {
                    throw new UserError(message: $this->translator->trans(id: 'error-alert-choosing-subscription-mode'));
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function getAuthor(array $values, User $viewer): Author
    {
        $authorId = $values['author'] ?? null;

        if (!$authorId) {
            return $viewer;
        }

        $author = $this->globalIdResolver->resolve(uuidOrGlobalId: $authorId, userOrAnon: $viewer);

        if (!$author) {
            throw new UserError(message: "No user or organization matching id : {$authorId}");
        }

        if ($viewer->isAdmin()) {
            return $author;
        }
        if ($author instanceof User && $viewer->isAdmin()) {
            return $author;
        }
        if ($author instanceof Organization && $viewer->isMemberOfOrganization(organization: $author)) {
            return $author;
        }

        return $viewer;
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function setProjects(Event $event, User $viewer, array $values): void
    {
        if (isset($values['projects'])) {
            $event->getProjects()->clear();
            foreach ($values['projects'] as $projectId) {
                $project = $this->globalIdResolver->resolve(uuidOrGlobalId: $projectId, userOrAnon: $viewer);
                if ($project) {
                    $event->addProject(project: $project);
                } else {
                    throw new UserError(message: 'No project matching id.');
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function setSteps(Event $event, User $viewer, array $values): void
    {
        if (isset($values['steps'])) {
            $event->getSteps()->clear();
            foreach ($values['steps'] as $stepId) {
                $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
                if ($step) {
                    $event->addStep(step: $step);
                } else {
                    throw new UserError(message: 'No step matching id.');
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    protected function submitEventFormData(
        Event $event,
        array &$values,
        FormFactoryInterface $formFactory
    ): void {
        if (isset($values['startAt'])) {
            $event->setStartAt(startAt: new \DateTime(datetime: $values['startAt']));
            unset($values['startAt']);
        }
        if (isset($values['endAt'])) {
            $event->setEndAt(endAt: new \DateTime(datetime: $values['endAt']));
            unset($values['endAt']);
        }
        if (\array_key_exists(key: 'author', array: $values)) {
            unset($values['author']);
        }
        if (\array_key_exists(key: 'animator', array: $values)) {
            unset($values['animator']);
        }
        if (\array_key_exists(key: 'owner', array: $values)) {
            unset($values['owner']);
        }
        if (\array_key_exists(key: 'projects', array: $values)) {
            unset($values['projects']);
        }
        if (\array_key_exists(key: 'steps', array: $values)) {
            unset($values['steps']);
        }

        $form = $formFactory->create(type: EventType::class, data: $event);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }
    }
}
