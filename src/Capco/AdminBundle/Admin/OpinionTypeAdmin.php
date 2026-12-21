<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Repository\ConsultationRepository;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Utils\RequestParameter;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Sonata\Form\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OpinionTypeAdmin extends AbstractAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'title',
    ];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ConsultationRepository $consultationRepository,
        private readonly OpinionTypeRepository $repository
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
        if (!$this->hasSubject()) {
            $this->setSubject(subject: new OpinionType());
        }
    }

    public function getPersistentParameters(): array
    {
        $subject = $this->getSubject();
        $consultationId = null;

        if (
            $this->hasParentFieldDescription()
            && $this->getParentFieldDescription()
                ->getAdmin()
                ->getSubject()
        ) {
            $consultationId = $this->getParentFieldDescription()
                ->getAdmin()
                ->getSubject()
                ->getId()
            ;
        } elseif ($subject && $subject->getConsultation()) {
            $consultationId = $subject->getConsultation()->getId();
        } elseif ($subject && $subject->getParent()) {
            $root = $subject->getParent();
            $cst = $root->getConsultation();
            $consultationId = $cst ? $cst->getId() : null;
        }

        $consultationId ??= RequestParameter::get(request: $this->getRequest(), key: 'consultation_id');

        $consultationName = RequestParameter::get(request: $this->getRequest(), key: 'consultation_name');

        return [
            'consultation_id' => $consultationId,
            'consultation_name' => $consultationName,
        ];
    }

    public function prePersist($object): void
    {
        if (!$object->getConsultation()) {
            $object->setConsultation(
                $this->consultationRepository->find(
                    id: $this->getPersistentParameter(name: 'consultation_id')
                )
            );
        }
    }

    protected function configure(): void
    {
        // $this->setTemplate('edit', '@CapcoAdmin/OpinionType/edit.html.twig');
        parent::configure();
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $commentSystemChoices = OpinionType::$commentSystemLabels;
        $user = $this->tokenStorage->getToken()->getUser();
        if (!$user->isSuperAdmin()) {
            unset($commentSystemChoices['opinion_type.comment_system.ok']);
        }

        $form
            ->with(name: 'admin.fields.opinion_type.group_info', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_options', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_votes', options: ['class' => 'col-md-6'])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_contribution', options: ['class' => 'col-md-6'])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_appendices', options: ['class' => 'col-md-12'])
            ->end()
            ->end()
        ;

        // Info
        // Options
        // Appendices
        $form
            ->with(name: 'admin.fields.opinion_type.group_info')
            ->add(name: 'title', type: null, options: [
                'label' => 'global.title',
            ])
            ->add(name: 'subtitle', type: null, options: [
                'label' => 'global.subtitle',
            ])
            ->add(name: 'description', type: CKEditorType::class, options: [
                'config_name' => 'admin_editor',
                'label' => 'global.description',
                'required' => false,
            ])
            ->add(name: 'parent', type: ModelType::class, options: [
                'label' => 'admin.fields.menu_item.parent',
                'required' => false,
                'query' => $this->createQueryForParent(),
                'btn_add' => false,
            ])
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
            ])
            ->add(name: 'slug', type: null, options: [
                'label' => 'global.link',
                'attr' => [
                    'readonly' => true,
                    'disabled' => true,
                ],
            ])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_options')
            ->add(name: 'color', type: ChoiceType::class, options: [
                'label' => 'global.color',
                'choices' => OpinionType::$colorsType,
                'translation_domain' => 'CapcoAppBundle',
            ])
            ->add(name: 'defaultFilter', type: ChoiceType::class, options: [
                'label' => 'admin.fields.opinion_type.default_filter',
                'choices' => Opinion::$sortCriterias,
                'translation_domain' => 'CapcoAppBundle',
            ])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_votes')
        ;

        if ($user->isSuperAdmin()) {
            $form->add(name: 'voteWidgetType', type: ChoiceType::class, options: [
                'label' => 'vote.type',
                'label_attr' => ['id' => 'voteWidgetType'],
                'choices' => OpinionType::$voteWidgetLabels,
                'translation_domain' => 'CapcoAppBundle',
                'required' => true,
            ]);
        }

        $form
            ->add(name: 'votesHelpText', type: TextareaType::class, options: [
                'label' => 'admin.fields.opinion_type.votes_help_text',
                'required' => false,
            ])
            ->add(name: 'votesThreshold', type: IntegerType::class, options: [
                'label' => 'admin.fields.opinion_type.votes_threshold',
                'required' => false,
            ])
            ->add(name: 'votesThresholdHelpText', type: TextareaType::class, options: [
                'label' => 'admin.fields.opinion_type.votes_threshold_help_text',
                'required' => false,
            ])
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_contribution')
            ->add(name: 'isEnabled', type: null, options: [
                'label' => 'admin.fields.opinion_type.is_enabled',
                'required' => false,
            ])
            ->add(name: 'versionable', type: null, options: [
                'label' => 'admin.fields.opinion_type.versionable',
                'required' => false,
            ])
            ->add(name: 'sourceable', type: null, options: [
                'label' => 'admin.fields.opinion_type.sourceable',
                'required' => false,
            ])
        ;
        if ($user->isSuperAdmin()) {
            $form->add(name: 'commentSystem', type: ChoiceType::class, options: [
                'label' => 'comment.type',
                'label_attr' => ['id' => 'commentSystem'],
                'choices' => $commentSystemChoices,
                'translation_domain' => 'CapcoAppBundle',
                'required' => true,
            ]);
        }
        $form
            ->end()
            ->with(name: 'admin.fields.opinion_type.group_appendices')
            ->add(
                name: 'appendixTypes',
                type: CollectionType::class,
                options: [
                    'label' => 'global.context.elements',
                    'by_reference' => false,
                    'required' => false,
                ],
                fieldDescriptionOptions: [
                    'edit' => 'inline',
                    'inline' => 'table',
                    'sortable' => 'position',
                ]
            )
            ->end()
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'edit', 'delete']);
    }

    private function createQueryForParent(): ProxyQuery
    {
        $consultationId = $this->getPersistentParameter(name: 'consultation_id');

        $qb = $this->repository
            ->createQueryBuilder(alias: 'ot')
            ->leftJoin(join: 'ot.consultation', alias: 'consultation')
            ->where(predicates: 'consultation.id = :consultationId')
            ->setParameter(key: 'consultationId', value: $consultationId)
        ;

        if ($this->getSubject()->getId()) {
            $qb->andWhere('ot.id != :otId')->setParameter(key: 'otId', value: $this->getSubject()->getId());
        }

        return new ProxyQuery(queryBuilder: $qb);
    }
}
