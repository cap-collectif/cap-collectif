<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalCommentRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Toggle\Manager;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Object\Metadata;
use Sonata\AdminBundle\Object\MetadataInterface;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\Form\Type\CollectionType;
use Sonata\Form\Type\DateTimePickerType;
use Sonata\Form\Validator\ErrorElement;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Constraints\Required;

final class ProjectAdmin extends CapcoAdmin
{
    protected ?string $classnameLabel = 'project';
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'publishedAt'];

    protected array $formOptions = ['cascade_validation' => true];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly Manager $manager,
        private readonly MediaProvider $mediaProvider,
        private readonly ElasticsearchDoctrineListener $elasticsearchDoctrineListener,
        private readonly ProposalCommentRepository $proposalCommentRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function validate(ErrorElement $errorElement, $object)
    {
        if (empty($object->getAuthors())) {
            $errorElement
                ->with(name: 'author')
                ->addConstraint(constraint: new Required())
                ->addViolation(message: 'global.required')
                ->end()
            ;
        }
    }

    public function postUpdate($object): void
    {
        // @var Project $object

        // Index project
        $this->elasticsearchDoctrineListener->addToMessageStack(entity: $object);

        // Index comments
        $comments = $this->proposalCommentRepository->getCommentsByProject(project: $object) ?? [];
        if (!empty($comments)) {
            $transform = function ($comment) {
                $this->elasticsearchDoctrineListener->addToMessageStack(entity: $comment);
            };

            $mappedComments = [];

            foreach ($comments as $key => $comment) {
                $mappedComments[$key] = $transform(comment: $comment);
            }
        }

        // Index Votes
        $selectionVotes = $this->proposalSelectionVoteRepository->getVotesByProject(project: $object) ?? [];
        $collectVotes = $this->proposalCollectVoteRepository->getVotesByProject(project: $object) ?? [];
        $votes = array_merge($collectVotes, $selectionVotes);
        if (!empty($votes)) {
            $transform = function ($vote) {
                $this->elasticsearchDoctrineListener->addToMessageStack(entity: $vote);
            };

            $mappedVotes = [];

            foreach ($votes as $key => $vote) {
                $mappedVotes[$key] = $transform(vote: $vote);
            }
        }

        parent::postUpdate(object: $object);
    }

    // For mosaic view
    public function getObjectMetadata($object): MetadataInterface
    {
        $cover = $object->getcover();
        if ($cover) {
            return new Metadata(
                title: $object->getTitle(),
                description: null,
                image: $this->mediaProvider->generatePublicUrl(
                    media: $cover,
                    format: $this->mediaProvider->getFormatName(media: $cover, format: 'form')
                )
            );
        }

        return parent::getObjectMetadata(object: $object);
    }

    public function getExportFormats(): array
    {
        return [];
    }

    /**
     * if user is supper admin return all else return only what I can see.
     */
    public function createQuery(): ProxyQueryInterface
    {
        $user = $this->tokenStorage->getToken()->getUser();
        if ($user->hasRole('ROLE_SUPER_ADMIN')) {
            return parent::createQuery();
        }

        $query = parent::createQuery();
        $query
            ->leftJoin($query->getRootAliases()[0] . '.authors', 'authors')
            ->andWhere(
                $query
                    ->expr()
                    ->andX(
                        $query->expr()->eq('authors.user', ':author'),
                        $query->expr()->eq($query->getRootAliases()[0] . '.visibility', 0)
                    )
            )
        ;
        $query->orWhere($query->expr()->gte($query->getRootAliases()[0] . '.visibility', 1));
        $query->setParameter('author', $user);

        if ($user->hasRole(UserRole::ROLE_PROJECT_ADMIN)) {
            $query
                ->andWhere($query->getRootAliases()[0] . '.owner = :owner')
                ->setParameter('owner', $user)
            ;
        }

        return $query;
    }

    protected function configure(): void
    {
        // $this->setTemplate('list', '@CapcoAdmin/Project/list.html.twig');
        parent::configure();
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'title', type: null, filterOptions: ['label' => 'global.title'])
            ->add(name: 'steps', type: null, filterOptions: ['label' => 'project.show.meta.step.title'])
            ->add(name: 'events', type: null, filterOptions: ['label' => 'global.events'])
            ->add(name: 'posts', type: null, filterOptions: ['label' => 'global.articles'])
            ->add(name: 'visibility', type: null, filterOptions: ['label' => 'who-can-see-this-project'])
            ->add(name: 'publishedAt', type: null, filterOptions: ['label' => 'global.publication'])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'opinionsRankingThreshold', type: null, filterOptions: [
                'label' => 'admin.fields.project.ranking.opinions_threshold',
            ])
            ->add(name: 'versionsRankingThreshold', type: null, filterOptions: [
                'label' => 'admin.fields.project.ranking.versions_threshold',
            ])
            ->add(name: 'includeAuthorInRanking', type: null, filterOptions: [
                'label' => 'admin.fields.project.ranking.include_author',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        // $this->setTemplate(
        $list->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
            'label' => 'global.title',
            'template' => '@CapcoAdmin/Project/title_list_field.html.twig',
        ]);
        if ($this->manager->isActive(name: 'themes')) {
            $list->add(name: 'themes', type: null, fieldDescriptionOptions: ['label' => 'global.themes']);
        }

        $actions = [
            'display' => [
                'template' => '@CapcoAdmin/Project/list__action_display.html.twig',
            ],
            'download' => [
                'template' => '@CapcoAdmin/CRUD/list__action_download.html.twig',
            ],
            'delete' => [
                'template' => '@CapcoAdmin/CRUD/list__action_delete.html.twig',
            ],
        ];

        $currentUser = $this->tokenStorage->getToken()->getUser();
        if ($currentUser->hasRole('ROLE_SUPER_ADMIN')) {
            $actions['duplicate'] = [
                'template' => '@CapcoAdmin/Project/list__action_duplicate.html.twig',
            ];
        }

        $list
            ->add(name: 'visibility', type: ChoiceType::class, fieldDescriptionOptions: [
                'template' => '@CapcoAdmin/Project/visibility_list_field.html.twig',
                'choices' => ProjectVisibilityMode::REVERSE_KEY_VISIBILITY,
                'label' => 'project-access',
                'catalogue' => 'CapcoAppBundle',
            ])
            ->add(name: 'publishedAt', type: null, fieldDescriptionOptions: ['label' => 'global.publication'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => $actions,
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $currentUser = $this->tokenStorage->getToken()->getUser();

        $form
            ->with(name: 'admin.fields.project.group_meta', options: ['class' => 'col-md-6'])
            ->end()
            ->with(name: 'admin.fields.project.group_ranking', options: ['class' => 'col-md-6'])
            ->end()
            ->with(name: 'admin.fields.project.group_steps', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'project-access', options: ['class' => 'col-md-6'])
            ->end()
            ->with(name: 'admin.fields.project.advanced', options: ['class' => 'col-md-6'])
            ->end()
        ;
        if ($currentUser->hasRole('ROLE_SUPER_ADMIN')) {
            $form->with(name: 'group.admin.parameters', options: ['class' => 'col-md-6'])->end();
        }
        $form
            ->end()
            ->with(name: 'admin.fields.project.group_meta')
            ->add(name: 'publishedAt', type: DateTimePickerType::class, options: [
                'label' => 'global.publication',
                'required' => true,
                'format' => 'dd/MM/yyyy HH:mm',
                'attr' => ['data-date-format' => 'DD/MM/YYYY HH:mm'],
            ])
        ;

        if ($this->manager->isActive(name: 'themes')) {
            $form->add(name: 'themes', type: ModelType::class, options: [
                'label' => 'global.themes',
                'required' => false,
                'multiple' => true,
                'by_reference' => false,
            ]);
        }

        // Ranking
        // Steps
        $form
            ->add(name: 'cover', type: ModelListType::class, options: ['required' => false, 'label' => 'global.image'])
            ->add(
                name: 'video',
                type: null,
                options: [
                    'label' => 'admin.fields.project.video',
                    'required' => false,
                    'help' => 'admin.help.project.video',
                ],
                fieldDescriptionOptions: ['link_parameters' => ['context' => 'project']]
            )
        ;
        if ($this->hasSubject()) {
            $form->add(name: 'districts', type: EntityType::class, options: [
                'mapped' => false,
                'class' => GlobalDistrict::class,
                'required' => false,
                'label' => 'proposal_form.districts',
                'data' => $this->globalDistrictRepository
                    ->createQueryBuilder(alias: 'd')
                    ->leftJoin(join: 'd.projectDistrictPositioners', alias: 'positioner')
                    ->andWhere('positioner.project = :project')
                    ->setParameter(key: 'project', value: $this->getSubject()->getId())
                    ->orderBy(sort: 'positioner.position', order: 'ASC')
                    ->getQuery()
                    ->getResult(),
                'choices' => $this->globalDistrictRepository->findAllOrderedByPosition(
                    projectId: $this->getSubject()->getId()
                ),
                'multiple' => true,
                'choice_label' => fn (GlobalDistrict $district) => $district->getName(),
            ]);
        }
        $form
            ->end()
            ->with(name: 'admin.fields.project.group_ranking')
            ->add(name: 'opinionsRankingThreshold', type: null, options: [
                'label' => 'admin.fields.project.ranking.opinions_threshold',
                'required' => false,
            ])
            ->add(name: 'versionsRankingThreshold', type: null, options: [
                'label' => 'admin.fields.project.ranking.versions_threshold',
                'required' => false,
            ])
            ->add(name: 'includeAuthorInRanking', type: null, options: [
                'label' => 'admin.fields.project.ranking.include_author',
                'required' => false,
            ])
            ->end()
            ->with(name: 'admin.fields.project.group_steps')
            ->add(
                name: 'steps',
                type: CollectionType::class,
                options: [
                    'label' => 'project.show.meta.step.title',
                    'by_reference' => false,
                    'required' => false,
                    'type_options' => [
                        'delete' => true,
                        'delete_options' => [
                            'type' => CheckboxType::class,
                            'type_options' => [
                                'mapped' => false,
                                'required' => false,
                                // we need to pass an empty label, without we got an error 500
                                // where is the logic, idk, this is sonata
                                'label' => '',
                            ],
                        ],
                    ],
                ],
                fieldDescriptionOptions: ['edit' => 'inline', 'inline' => 'table', 'sortable' => 'position']
            )
            ->end()
        ;

        $form
            ->with(name: 'project-access')
            ->add(name: 'visibility', type: ChoiceType::class, options: [
                'choices' => ProjectVisibilityMode::VISIBILITY_WITH_HELP_TEXT,
                'label' => 'who-can-see-this-project',
                'multiple' => false,
                'expanded' => true,
                'required' => true,

                'choice_translation_domain' => 'CapcoAppBundle',
                'attr' => ['class' => 'project-visibility-selector'],
            ])
            ->add(name: 'restrictedViewerGroups', type: null, options: [
                'attr' => ['class' => 'project-visibility-group-selector'],
            ])
            ->end()
            ->with(name: 'admin.fields.project.advanced')
            ->add(name: 'metaDescription', type: null, options: [
                'label' => 'global.meta.description',
                'required' => false,
                'help' => 'admin.help.metadescription',
            ])
            ->end()
        ;
        if ($currentUser->hasRole('ROLE_SUPER_ADMIN')) {
            $form->with(name: 'group.admin.parameters');
            $form->add(name: 'opinionCanBeFollowed', type: null, options: [
                'label' => 'enable-proposal-tracking',
                'required' => false,
            ]);
            $form->end();
        }
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show->with(name: 'admin.fields.project.general')->end();

        $show
            ->with(name: 'admin.fields.project.general')
            ->add(name: 'title', type: null, fieldDescriptionOptions: ['label' => 'global.title'])
            ->add(name: 'visibility', type: null, fieldDescriptionOptions: ['label' => 'who-can-see-this-project'])
            ->add(name: 'publishedAt', type: null, fieldDescriptionOptions: ['label' => 'global.publication'])
            ->add(name: 'cover', type: null, fieldDescriptionOptions: [
                'template' => '@CapcoAdmin/Project/cover_show_field.html.twig',
                'label' => 'global.image',
            ])
            ->add(name: 'video', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.project.video'])
        ;

        if ($this->manager->isActive(name: 'themes')) {
            $show->add(name: 'themes', type: null, fieldDescriptionOptions: ['label' => 'global.themes']);
        }

        $show
            ->add(name: 'steps', type: null, fieldDescriptionOptions: ['label' => 'project.show.meta.step.title'])
            ->add(name: 'events', type: null, fieldDescriptionOptions: ['label' => 'global.events'])
            ->add(name: 'posts', type: null, fieldDescriptionOptions: ['label' => 'global.articles'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: 'opinionsRankingThreshold', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.project.ranking.opinions_threshold',
            ])
            ->add(name: 'versionsRankingThreshold', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.project.ranking.versions_threshold',
            ])
            ->add(name: 'includeAuthorInRanking', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.project.ranking.include_author',
            ])
            ->end()
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add(name: 'duplicate');
        $collection->clearExcept(routeList: ['edit', 'delete', 'show', 'duplicate']);
        $collection->add(name: 'preview', pattern: $this->getRouterIdParameter() . '/preview');
    }
}
