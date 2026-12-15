<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\Indexer;
use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProposalAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'proposal';

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly Indexer $indexer,
        private readonly ElasticsearchDoctrineListener $elasticsearchDoctrineListener,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function preRemove($object): void
    {
        $this->indexer->remove(entityFQN: $object::class, identifier: $object->getId());
        $this->indexer->finishBulk();
        parent::preRemove(object: $object);
    }

    public function postUpdate($object): void
    {
        // @var Proposal $object

        // Index Proposal
        $this->elasticsearchDoctrineListener->addToMessageStack(entity: $object);

        // Index Comments
        $comments = $object->getComments();
        if (null !== $comments) {
            foreach ($comments->toArray() as $comment) {
                $this->elasticsearchDoctrineListener->addToMessageStack(entity: $comment);
            }
        }

        // Index votes
        $collectVotes = $object->getCollectVotes()->toArray();
        $selectionVotes = $object->getSelectionVotes()->toArray();
        $votes = array_merge($collectVotes, $selectionVotes);
        if (!empty($votes)) {
            foreach ($votes as $vote) {
                $this->elasticsearchDoctrineListener->addToMessageStack(entity: $vote);
            }
        }

        parent::postUpdate(object: $object);
    }

    public function getObject($id): ?object
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ($user->hasRole('ROLE_SUPER_ADMIN')) {
            $filters = $this->entityManager->getFilters();
            if ($filters->isEnabled(name: 'softdeleted')) {
                $filters->disable(name: 'softdeleted');
            }
        }

        return parent::getObject(id: $id);
    }

    // The proposal list is served by Admin Next: only the edit page remains
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['edit']);
    }

    protected function configure(): void
    {
        $this->setTemplates(templates: [
            'edit' => '@CapcoAdmin/Proposal/edit.html.twig',
        ]);
    }
}
