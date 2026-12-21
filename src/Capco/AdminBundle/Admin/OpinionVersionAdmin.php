<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\Type\TrashedStatusType;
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
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class OpinionVersionAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'opinion_version';

    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'ASC', '_sort_by' => 'title'];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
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
            ->leftJoin($query->getRootAliases()[0] . '.parent', 'pa')
            ->innerJoin('pa.consultation', 'pac')
            ->innerJoin('pac.step', 's')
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

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'title', type: null, filterOptions: ['label' => 'global.title'])
            ->add(name: 'body', type: null, filterOptions: ['label' => 'global.contenu'])
            ->add(name: 'comment', type: null, filterOptions: ['label' => 'global.explanation'])
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn (User $entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'parent', type: null, filterOptions: ['label' => 'admin.fields.opinion_version.parent'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
            ->add(name: 'trashedStatus', type: null, filterOptions: ['label' => 'global.is_trashed'])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'parent.consultation.step.projectAbstractStep.project', type: null, filterOptions: [
                'label' => 'global.participative.project.label',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
                'template' => '@CapcoAdmin/common/title_list_field.html.twig',
                'route' => [
                    'name' => 'edit',
                ],
            ])
            ->add(name: 'body', type: null, fieldDescriptionOptions: [
                'label' => 'global.contenu',
                'template' => '@CapcoAdmin/common/body_list_field.html.twig',
            ])
            ->add(name: 'comment', type: null, fieldDescriptionOptions: ['label' => 'global.explanation'])
            ->add(name: 'author', type: null, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/common/author_list_field.html.twig',
            ])
            ->add(name: 'project', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
                'template' => '@CapcoAdmin/Proposal/project_list_field.html.twig',
            ])
            ->add(name: 'parent', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.opinion_version.parent',
                'template' => '@CapcoAdmin/OpinionVersion/parent_list_field.html.twig',
            ])
            ->add(name: 'published', type: null, fieldDescriptionOptions: [
                'label' => 'global.published',
                'editable' => false,
            ])
            ->add(name: 'trashedStatus', type: null, fieldDescriptionOptions: [
                'label' => 'global.is_trashed',
                'template' => '@CapcoAdmin/Trashable/trashable_status.html.twig',
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => ['delete' => []],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->with(name: 'global.contenu', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion_version.group_publication', options: ['class' => 'col-md-12'])
            ->end()
            ->with(name: 'admin.fields.opinion_version.group_answer', options: ['class' => 'col-md-12'])
            ->end()
            ->end()
        ;
        $form
            ->with(name: 'global.contenu')
            ->add(name: 'title', type: null, options: ['label' => 'global.title'])
            ->add(name: 'author', type: ModelAutocompleteType::class, options: [
                'label' => 'global.author',
                'property' => 'username,email',
                'to_string_callback' => fn (User $entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
            ])
            ->add(name: 'parent', type: ModelType::class, options: ['label' => 'admin.fields.opinion_version.parent'])
            ->add(name: 'body', type: CKEditorType::class, options: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
            ])
            ->add(name: 'comment', type: CKEditorType::class, options: [
                'label' => 'global.explanation',
                'config_name' => 'admin_editor',
            ])
            ->end()

            ->with(name: 'admin.fields.opinion_version.group_publication')
            ->add(name: 'published', type: null, options: [
                'label' => 'global.published',
                'disabled' => true,
                'attr' => ['readonly' => true],
            ])
            ->add(name: 'trashedStatus', type: TrashedStatusType::class, options: [
                'label' => 'global.is_trashed',
            ])
            ->add(name: 'trashedReason', type: null, options: ['label' => 'global.trashed_reason'])
            ->end()

            ->with(name: 'admin.fields.opinion_version.group_answer')
            ->add(name: 'answer', type: ModelListType::class, options: [
                'label' => 'official.answer',
                'btn_list' => false,
                'required' => false,
            ])
            ->end()
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['list', 'create', 'edit', 'delete', 'show']);
    }

    protected function configureShowFields(ShowMapper $show): void {}

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/CRUD/edit.html.twig');
    }
}
