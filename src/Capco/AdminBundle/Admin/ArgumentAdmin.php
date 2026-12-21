<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\Type\TrashedStatusType;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelAutocompleteType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ArgumentAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'argument';

    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'updatedAt'];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly TokenStorageInterface $tokenStorage
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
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
            ->leftJoin($query->getRootAliases()[0] . '.opinion', 'op')
            ->innerJoin('op.consultation', 'opc')
            ->innerJoin('opc.step', 's')
            ->leftJoin('s.projectAbstractStep', 'pAs')
            ->leftJoin('pAs.project', 'p')
            ->leftJoin('p.authors', 'authors')
            ->orWhere(
                $query
                    ->expr()
                    ->andX(
                        $query->expr()->eq(':author', 'authors.user'),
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
            ->add(name: 'type', type: null, filterOptions: ['label' => 'admin.fields.argument.type'])
            ->add(name: 'opinion', type: null, filterOptions: ['label' => 'global.proposal'])
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'username,email',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
            ->add(name: 'trashedStatus', type: null, filterOptions: ['label' => 'global.is_trashed'])
            ->add(name: 'opinion.consultation.step.projectAbstractStep.project', type: null, filterOptions: [
                'label' => 'global.participative.project.label',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->addIdentifier(name: 'body', type: null, fieldDescriptionOptions: [
                'label' => 'global.contenu',
                'template' => '@CapcoAdmin/common/body_list_field.html.twig',
                'route' => [
                    'name' => 'edit',
                ],
            ])
            ->add(name: 'type', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.argument.type',
                'template' => '@CapcoAdmin/Argument/type_list_field.html.twig',
                'typesLabels' => Argument::$argumentTypesLabels,
            ])
            ->add(name: 'opinion', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.proposal',
                'template' => '@CapcoAdmin/common/opinion_list_field.html.twig',
            ])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/common/author_list_field.html.twig',
            ])
            ->add(name: 'project', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
                'template' => '@CapcoAdmin/Proposal/project_list_field.html.twig',
            ])
            ->add(name: 'votesCount', type: null, fieldDescriptionOptions: ['label' => 'global.vote.count.label'])
            ->add(name: 'published', type: null, fieldDescriptionOptions: [
                'editable' => false,
                'label' => 'global.published',
            ])
            ->add(name: 'trashedStatus', type: null, fieldDescriptionOptions: [
                'label' => 'global.is_trashed',
                'template' => '@CapcoAdmin/Trashable/trashable_status.html.twig',
            ])
            ->add(name: 'updatedAt', type: 'datetime', fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'label' => 'link_actions',
                'actions' => ['show' => [], 'edit' => [], 'delete' => []],
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'type', type: ChoiceType::class, options: [
                'label' => 'admin.fields.argument.type',
                'choices' => array_flip(array: Argument::$argumentTypesLabels),
                'translation_domain' => 'CapcoAppBundle',
            ])
            ->add(name: 'published', type: null, options: [
                'label' => 'global.published',
                'disabled' => true,
                'attr' => ['readonly' => true],
            ])
            ->add(name: 'opinion', type: ModelAutocompleteType::class, options: [
                'label' => 'global.proposal',
                'property' => 'title',
            ])
            ->add(name: 'author', type: ModelAutocompleteType::class, options: [
                'label' => 'global.author',
                'property' => 'username,email',
                'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
            ])
            ->add(name: 'body', type: null, options: ['label' => 'global.contenu', 'attr' => ['rows' => 10]])
            ->add(name: 'trashedStatus', type: TrashedStatusType::class, options: [
                'label' => 'global.is_trashed',
            ])
            ->add(name: 'trashedReason', type: null, options: [
                'label' => 'global.trashed_reason',
                'required' => false,
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void {}
}
