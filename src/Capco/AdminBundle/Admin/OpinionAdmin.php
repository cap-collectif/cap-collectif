<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\Type\TrashedStatusType;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelAutocompleteType;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Sonata\Form\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OpinionAdmin extends CapcoAdmin
{
    protected ?string $classnameLabel = 'proposal';

    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'ASC', '_sort_by' => 'title'];

    /** @var array<string, mixed> */
    protected array $formOptions = ['cascade_validation' => true];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly OpinionTypeRepository $opinionTypeRepository
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function getPersistentParameters(): array
    {
        $opinionTypeId
            = $this->hasSubject() && $this->getSubject()->getOpinionType()
                ? $this->getSubject()
                    ->getOpinionType()
                    ->getId()
                : RequestParameter::get(request: $this->getRequest(), key: 'opinion_type_id');

        return ['opinion_type' => $opinionTypeId];
    }

    public function getBatchActions(): array
    {
        return [];
    }

    /**
     * if user is supper admin return all else return only what I can see.
     */
    public function createQuery(): ProxyQueryInterface
    {
        $user = $this->tokenStorage->getToken() ? $this->tokenStorage->getToken()->getUser() : null;
        if ($user && $user->hasRole('ROLE_SUPER_ADMIN')) {
            return parent::createQuery();
        }

        $query = parent::createQuery();

        $query
            ->innerJoin($query->getRootAliases()[0] . '.consultation', 'oc')
            ->innerJoin('oc.step', 's')
            ->leftJoin('s.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'p')
            ->leftJoin('p.authors', 'authors')
            ->orWhere(
                $query
                    ->expr()
                    ->andX(
                        $query->expr()->eq('authors.user', ':author'),
                        $query->expr()->eq('p.visibility', ProjectVisibilityMode::VISIBILITY_ME)
                    )
            )
        ;
        $query->orWhere(
            $query->expr()->gte('p.visibility', ProjectVisibilityMode::VISIBILITY_ADMIN)
        );
        $query->setParameter('author', $user);

        return $query;
    }

    public function getNewInstance(): object
    {
        /** @var Opinion $opinion */
        $opinion = parent::getNewInstance();

        if ($opinionTypeId = RequestParameter::get(request: $this->getRequest(), key: 'opinion_type')) {
            $opinionType = $this->opinionTypeRepository->find(id: $opinionTypeId);
            $opinion->setConsultation(consultation: $opinionType ? $opinionType->getConsultation() : null);
        }

        return $opinion;
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'id', type: null, filterOptions: ['label' => 'admin.fields.opinion.id'])
            ->add(name: 'title', type: null, filterOptions: ['label' => 'global.title'])
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'consultation.step.projectAbstractStep.project', type: null, filterOptions: [
                'label' => 'global.participative.project.label',
            ])
            ->add(name: 'consultation', type: null, filterOptions: ['label' => 'global.consultation'])
            ->add(name: 'OpinionType', type: null, filterOptions: ['label' => 'global.category'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
            ->add(name: 'pinned', type: null, filterOptions: ['label' => 'admin.fields.comment.pinned'])
            ->add(name: 'trashedStatus', type: null, filterOptions: ['label' => 'global.is_trashed'])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'id', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.opinion.id'])
            ->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
                'template' => '@CapcoAdmin/common/title_list_field.html.twig',
            ])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/common/author_list_field.html.twig',
            ])
            ->add(name: 'project', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
                'template' => '@CapcoAdmin/Proposal/project_list_field.html.twig',
            ])
            ->add(name: 'OpinionType', type: null, fieldDescriptionOptions: ['label' => 'global.category'])
            ->add(name: 'consultation', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.consultation',
            ])
            ->add(name: 'dummy', type: IntegerType::class, fieldDescriptionOptions: [
                'label' => 'global.vote',
                'mapped' => false,
                'template' => '@CapcoAdmin/Opinion/vote_count_list_field.html.twig',
            ])
            ->add(name: 'position', type: null, fieldDescriptionOptions: ['label' => 'global.position'])
            ->add(name: 'published', type: null, fieldDescriptionOptions: [
                'editable' => false,
                'label' => 'global.published',
            ])
            ->add(name: 'pinned', type: null, fieldDescriptionOptions: ['editable' => true, 'label' => 'global.pinned.label'])
            ->add(name: 'trashedStatus', type: null, fieldDescriptionOptions: [
                'label' => 'global.is_trashed',
                'template' => '@CapcoAdmin/Trashable/trashable_status.html.twig',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => ['edit' => [], 'delete' => []],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $subjectHasAppendices = $this->hasSubject()
            ? $this->getSubject()
                ->getAppendices()
                ->count() > 0
            : null;
        $disabled = $this->hasSubject() && null !== $this->getSubject()->getId();
        $classname = $subjectHasAppendices ? '' : 'hidden';
        $form
            ->with(name: 'admin.fields.opinion.group_content', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion.group_appendices', options: ['class' => 'col-md-12 ' . $classname])
            ->end()
            ->with(name: 'admin.fields.opinion.group_publication', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion.group_answer', options: ['class' => 'col-md-12'])
            ->end()
            ->end()
        ;
        // Content
        // Appendices
        // Publication
        // Answer
        $form
            ->with(name: 'admin.fields.opinion.group_content')
            ->add(name: 'title', type: null, options: ['label' => 'global.title'])
            ->add(name: 'author', type: ModelAutocompleteType::class, options: [
                'label' => 'global.author',
                'property' => 'username,email',
                'to_string_callback' => fn (User $entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
            ])
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
                'required' => false,
            ])
            ->add(name: 'body', type: CKEditorType::class, options: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
            ])
            ->add(name: 'consultation', type: null, options: [
                'disabled' => $disabled,
                'label' => 'global.consultation',
                'required' => true,
            ])
            ->end()
            ->with(name: 'admin.fields.opinion.group_appendices')
            ->add(name: 'appendices', type: CollectionType::class, options: [
                'label' => 'global.context.elements',
                'by_reference' => false,
                'required' => false,
                'btn_add' => false,
                'type_options' => ['delete' => false, 'btn_add' => false],
                'attr' => ['class' => $classname],
            ])
            ->end()
            ->with(name: 'admin.fields.opinion.group_publication')
            ->add(name: 'published', type: null, options: [
                'label' => 'global.published',
                'disabled' => true,
                'attr' => ['readonly' => true],
            ])
            ->add(name: 'pinned', type: null, options: [
                'label' => 'admin.fields.comment.pinned',
                'required' => false,
            ])
            ->add(name: 'trashedStatus', type: TrashedStatusType::class, options: [
                'label' => 'global.is_trashed',
            ])
            ->add(name: 'trashedReason', type: null, options: ['label' => 'global.trashed_reason'])
            ->end()
            ->with(name: 'admin.fields.opinion.group_answer')
            ->add(name: 'answer', type: ModelListType::class, options: [
                'btn_list' => false,
                'label' => 'official.answer',
                'required' => false,
            ])
            ->end()
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['list', 'create', 'edit', 'delete', 'export']);
    }
}
