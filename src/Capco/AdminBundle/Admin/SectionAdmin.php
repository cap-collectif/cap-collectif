<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryEventsResolver;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryVotesResolver;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\SectionRepository;
use Capco\AppBundle\Toggle\Manager;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Overblog\GraphQLBundle\Definition\Argument;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class SectionAdmin extends AbstractAdmin
{
    protected $baseRouteName = 'capco_admin_section';
    protected $baseRoutePattern = 'capco/app/section';
    protected ?string $classnameLabel = 'section';

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'position',
    ];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly Manager $manager,
        private readonly SectionRepository $repository,
        private readonly QueryVotesResolver $queryVotesResolver,
        private readonly QueryEventsResolver $queryEventsResolver,
        private readonly CollectStepRepository $collectStepRepository
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function createQuery(): ProxyQueryInterface
    {
        $ids = [];
        foreach ($this->repository->findAll() as $section) {
            if ($this->manager->containsEnabledFeature(features: $section->getAssociatedFeatures())) {
                $ids[] = $section->getId();
            }
        }

        $query = parent::createQuery();
        $query->andWhere($query->expr()->in($query->getRootAliases()[0] . '.id', ':ids'));
        $query->setParameter('ids', $ids);

        return $query;
    }

    public function getBatchActions(): array
    {
        return [];
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'title', type: null, filterOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'position', type: null, filterOptions: [
                'label' => 'global.position',
            ])
            ->add(name: 'teaser', type: null, filterOptions: [
                'label' => 'global.subtitle',
            ])
            ->add(name: 'body', type: null, filterOptions: [
                'label' => 'global.contenu',
            ])
            ->add(name: 'enabled', type: null, filterOptions: [
                'label' => 'global.published',
            ])
            ->add(name: 'createdAt', type: null, filterOptions: [
                'label' => 'global.creation',
            ])
            ->add(name: 'updatedAt', type: null, filterOptions: [
                'label' => 'global.maj',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'move_actions', type: 'actions', fieldDescriptionOptions: [
                'label' => 'admin.action.highlighted_content.move_actions.label',
                'template' => '@SonataAdmin/CRUD/list__action.html.twig',
                'type' => 'action',
                'code' => 'Action',
                'actions' => [
                    'up' => [
                        'template' => '@CapcoAdmin/Section/list__action_up.html.twig',
                    ],
                    'down' => [
                        'template' => '@CapcoAdmin/Section/list__action_down.html.twig',
                    ],
                ],
            ])
            ->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
                'route' => [
                    'name' => 'edit',
                ],
            ])
            ->add(name: 'enabled', type: null, fieldDescriptionOptions: [
                'label' => 'global.published',
                'editable' => true,
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.creation',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.maj',
            ])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => [
                    'edit' => [],
                    'delete' => [
                        'template' => '@CapcoAdmin/Section/list__action_delete.html.twig',
                    ],
                ],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $fields = Section::$fieldsForType[$this->getSubject()->getType()];
        $subject = $this->getSubject();

        $form->with(name: 'admin.label.settings.global');
        if ($fields['title']) {
            $form->add(name: 'title', type: TextType::class, options: [
                'label' => 'global.title',
                'required' => true,
                'help' => 'be-concise-1-or-2-words',
            ]);
        } else {
            $form->add(name: 'title', type: TextType::class, options: [
                'label' => 'global.title',
                'attr' => ['readonly' => true],
            ]);
        }

        if ($fields['teaser']) {
            $form->add(name: 'teaser', type: TextType::class, options: [
                'label' => 'global.subtitle',
                'required' => false,
                'help' => 'support-your-title',
            ]);
        }

        if ($fields['body']) {
            $form->add(name: 'body', type: CKEditorType::class, options: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
            ]);
        }

        if ($fields['nbObjects']) {
            $form->add(name: 'nbObjects', type: null, options: [
                'label' => 'admin.fields.section.nb_objects',
            ]);
        }

        if ($subject && 'proposals' === $subject->getType()) {
            $form->add(name: 'step', type: ModelType::class, options: [
                'label' => 'global.collect.step.label',
                'required' => true,
                'query' => $this->createQueryForCollectSteps(),
            ]);
        }
        $form->end();

        if ($subject && 'metrics' === $subject->getType()) {
            $args = new Argument(rawArguments: ['first' => 100]);

            $basicsMetricsLabel
                = $this->queryVotesResolver->__invoke(args: $args)->getTotalCount() > 0
                    ? 'admin.fields.section.basicsMetrics'
                    : 'admin.fields.section.basicsMetricsNoVotes';

            $form
                ->with(name: 'admin.label.section.display.metrics')
                ->add(name: 'metricsToDisplayBasics', type: null, options: [
                    'label' => $basicsMetricsLabel,
                ])
                ->add(name: 'metricsToDisplayProjects', type: null, options: [
                    'label' => 'admin.fields.section.projectsMetrics',
                ])
            ;

            if ($this->queryEventsResolver->getEventsConnection(args: $args)->getTotalCount() > 0) {
                $form->add(name: 'metricsToDisplayEvents', type: null, options: [
                    'label' => 'global.events',
                ]);
            }
            $form->end();
        }

        $form
            ->with(name: 'admin.label.section.publication')
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
            ])
            ->add(name: 'enabled', type: null, options: [
                'label' => 'global.published',
                'required' => false,
            ])
            ->end()
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'enabled', type: null, fieldDescriptionOptions: [
                'label' => 'global.published',
            ])
            ->add(name: 'position', type: null, fieldDescriptionOptions: [
                'label' => 'global.position',
            ])
            ->add(name: 'teaser', type: CKEditorType::class, fieldDescriptionOptions: [
                'label' => 'global.subtitle',
                'config_name' => 'admin_editor',
            ])
            ->add(name: 'body', type: CKEditorType::class, fieldDescriptionOptions: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
            ])
            ->add(name: 'nbObjects', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.section.nb_objects',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.creation',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.maj',
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add(name: 'down', pattern: $this->getRouterIdParameter() . '/down');
        $collection->add(name: 'up', pattern: $this->getRouterIdParameter() . '/up');
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/CRUD/edit.html.twig');
    }

    private function createQueryForCollectSteps(): ProxyQuery
    {
        $qb = $this->collectStepRepository
            ->createQueryBuilder(alias: 'cs')
            ->where(predicates: 'cs.isEnabled = :enabled')
            ->setParameter(key: 'enabled', value: true)
        ;

        return new ProxyQuery(queryBuilder: $qb);
    }
}
