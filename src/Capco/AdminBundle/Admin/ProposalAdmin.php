<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionCollection;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ProposalAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'proposal';
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'createdAt'];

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

    public function getList(): FieldDescriptionCollection
    {
        // Remove APC Cache for soft delete
        $this->entityManager
            ->getConfiguration()
            ->getResultCacheImpl()
            ->deleteAll()
        ;

        return parent::getList();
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

    /**
     * if user is supper admin return all else return only what I can see.
     */
    public function createQuery(): ProxyQueryInterface
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ($user->hasRole('ROLE_SUPER_ADMIN') || $user->hasRole('ROLE_ADMIN')) {
            $filters = $this->entityManager->getFilters();
            if ($filters->isEnabled(name: 'softdeleted')) {
                $filters->disable(name: 'softdeleted');
            }

            return parent::createQuery();
        }

        $query = parent::createQuery();
        // Not published are not visible
        // Others depends on project visibility
        $query
            ->leftJoin($query->getRootAliases()[0] . '.proposalForm', 'pF')
            ->leftJoin('pF.step', 's')
            ->leftJoin('s.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'p')
            ->leftJoin('p.authors', 'authors')
            ->andWhere($query->getRootAliases()[0] . '.published = true')
            ->andWhere(
                $query
                    ->expr()
                    ->orX(
                        $query
                            ->expr()
                            ->andX(
                                $query->expr()->eq('authors.user', ':author'),
                                $query
                                    ->expr()
                                    ->eq('p.visibility', ProjectVisibilityMode::VISIBILITY_ME)
                            ),
                        $query->expr()->gte('p.visibility', ProjectVisibilityMode::VISIBILITY_ADMIN)
                    )
            )
        ;
        $query->setParameter('author', $user);

        return $query;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'fullReference', type: null, fieldDescriptionOptions: ['label' => 'global.reference'])
            ->add(name: 'titleInfo', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
                'template' => '@CapcoAdmin/Proposal/title_list_field.html.twig',
            ])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/common/author_list_field.html.twig',
            ])
            ->add(name: 'project', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
                'template' => '@CapcoAdmin/Proposal/project_list_field.html.twig',
            ])
            ->add(name: 'category', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.category'])
            ->add(name: 'district', type: ModelType::class, fieldDescriptionOptions: ['label' => 'proposal.district'])
            ->add(name: 'lastStatus', type: null, fieldDescriptionOptions: [
                'label' => 'global.status',
                'template' => '@CapcoAdmin/Proposal/last_status_list_field.html.twig',
            ])
            ->add(name: 'publicationStatus', type: null, fieldDescriptionOptions: [
                'mapped' => false,
                'label' => 'global.state',
                'template' => '@CapcoAdmin/Proposal/state_list_field.html.twig',
            ])
            ->add(name: 'evaluers', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.proposal.evaluers'])
            ->addIdentifier(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'updatedInfo', type: 'datetime', fieldDescriptionOptions: [
                'label' => 'global.maj',
                'template' => '@CapcoAdmin/common/updated_info_list_field.html.twig',
            ])
        ;
    }

    // Fields to be shown on filter forms
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $currentUser = $this->tokenStorage->getToken()->getUser();

        $filter
            ->add(name: 'title', type: null, filterOptions: ['label' => 'global.title'])
            ->add(name: 'reference', type: null, filterOptions: ['label' => 'global.ref'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
            ->add(name: 'createdAt', type: null, filterOptions: ['label' => 'global.creation'])
            ->add(name: 'trashedStatus', type: null, filterOptions: ['label' => 'project.trash'])
            ->add(name: 'draft', type: null, filterOptions: ['label' => 'proposal.state.draft'])
            ->add(name: 'updateAuthor', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'property' => 'email,username',
                    'label' => 'admin.fields.proposal.updateAuthor',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'district', type: null, filterOptions: ['label' => 'proposal.district'])
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'likers', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'admin.fields.proposal.likers',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'admin.fields.proposal.updated_at'])
        ;
        if ($currentUser->hasRole('ROLE_SUPER_ADMIN')) {
            $filter->add(name: 'deletedAt', type: null, filterOptions: ['label' => 'global.deleted']);
        }
        $filter
            ->add(name: 'status', type: null, filterOptions: ['label' => 'global.status'])
            ->add(name: 'estimation', type: null, filterOptions: ['label' => 'admin.fields.proposal.estimation'])
            ->add(name: 'proposalForm.step.projectAbstractStep.project', type: null, filterOptions: [
                'label' => 'global.participative.project.label',
            ])
            ->add(name: 'evaluers', type: null, filterOptions: ['label' => 'admin.global.evaluers'])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['batch', 'list', 'edit']);
    }

    protected function configure(): void
    {
        $this->setTemplates(templates: [
            'edit' => '@CapcoAdmin/Proposal/edit.html.twig',
            'list' => '@CapcoAdmin/Proposal/list.html.twig',
        ]);
    }
}
