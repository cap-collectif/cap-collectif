<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Repository\OpinionTypeRepository;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

class ConsultationAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'consultation';

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'title',
    ];

    public function __construct(
        $code,
        $class,
        $baseControllerName,
        private readonly OpinionTypeRepository $opinionTypeRepository
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/Consultation/edit.html.twig');
        parent::configure();
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'title', type: null, filterOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'opinionTypes', type: null, filterOptions: [
                'label' => 'admin.fields.consultation.opinion_types',
            ])
            ->add(name: 'updatedAt', type: null, filterOptions: [
                'label' => 'global.maj',
            ])
            ->add(name: 'createdAt', type: null, filterOptions: [
                'label' => 'global.creation',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'step', type: null, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
            ])
            ->add(name: 'opinionTypes', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.consultation.opinion_types',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.maj',
            ])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => [
                    'edit' => [],
                    'delete' => [],
                ],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form->with(name: 'admin.fields.step.group_general')->add(name: 'title', type: null, options: [
            'label' => 'global.title',
        ]);
        if ($this->getSubject()->getId()) {
            $form
                ->add(name: 'description', type: CKEditorType::class, options: [
                    'label' => 'global.description',
                    'config_name' => 'admin_editor',
                    'required' => false,
                ])
                ->add(name: 'illustration', type: ModelListType::class, options: [
                    'required' => false,
                    'label' => 'global.illustration',
                    'help' => 'help-text-description-step',
                ])
                ->add(name: 'step', type: null, options: [
                    'label' => 'admin.label.step',
                    'required' => false,
                ])
            ;
        }
        $form->end();
        if ($this->getSubject()->getId()) {
            $form
                ->with(name: 'plan-consultation')
                ->add(name: 'opinionCountShownBySection', type: null, options: [
                    'label' => 'admin.fields.step.opinionCountShownBySection',
                    'required' => true,
                ])
                ->add(name: 'opinionTypes', type: ModelType::class, options: [
                    'label' => 'admin.fields.consultation.opinion_types',
                    'query' => $this->createQueryForOpinionTypes(),
                    'by_reference' => false,
                    'multiple' => true,
                    'expanded' => true,
                    'required' => true,
                    'disabled' => true,
                ])
                ->end()
                ->with(name: 'submission-of-proposals')
                ->add(name: 'titleHelpText', type: null, options: [
                    'label' => 'admin.fields.proposal_form.title_help_text',
                    'required' => false,
                    'help' => 'admin.fields.proposal_form.help_text_title_help_text',
                ])
                ->add(name: 'descriptionHelpText', type: null, options: [
                    'label' => 'admin.fields.proposal_form.description_help_text',
                    'required' => false,
                    'help' => 'admin.fields.proposal_form.help_text_description_help_text',
                ])
                ->end()
                ->with(name: 'admin.label.settings.notifications', options: [
                    'description' => 'receive-email-notification-when-a-contribution-is',
                ])
                ->add(name: 'moderatingOnReport', type: CheckboxType::class, options: [
                    'label' => 'reported',
                    'mapped' => false,
                    'value' => true,
                    'disabled' => true,
                    'attr' => ['readonly' => true, 'checked' => true],
                ])
                ->add(name: 'moderatingOnCreate', type: null, options: ['label' => 'admin.fields.synthesis.enabled'])
                ->add(name: 'moderatingOnUpdate', type: null, options: [
                    'label' => 'global.modified',
                ])
                ->end()
                ->with(name: 'admin.fields.step.advanced')
                ->add(name: 'metaDescription', type: null, options: [
                    'label' => 'global.meta.description',
                    'required' => false,
                    'help' => 'admin.help.metadescription',
                ])
                ->add(name: 'customCode', type: null, options: [
                    'label' => 'admin.customcode',
                    'required' => false,
                    'help' => 'admin.help.customcode',
                    'attr' => [
                        'rows' => 10,
                        'placeholder' => '<script type="text/javascript"> </script>',
                    ],
                ])
                ->end()
            ;
        }
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'opinionTypes', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.consultation.opinion_types',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.maj',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.creation',
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'delete', 'list', 'edit']);
    }

    private function createQueryForOpinionTypes(): ProxyQuery
    {
        $subject = $this->getSubject()->getId() ? $this->getSubject() : null;
        $qb = $this->opinionTypeRepository->getOrderedRootNodesQueryBuilder(consultation: $subject);

        return new ProxyQuery(queryBuilder: $qb);
    }
}
