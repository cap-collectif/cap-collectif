<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ReplyAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'reply';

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
            ->leftJoin($query->getRootAliases()[0] . '.questionnaire', 'q')
            ->leftJoin('q.step', 's')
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
            ->add(name: 'id', type: null, filterOptions: ['label' => 'admin.fields.reply.id'])
            ->add(name: 'author', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'questionnaire.step', type: null, filterOptions: ['label' => 'global.questionnaire'])
            ->add(name: 'questionnaire.step.projectAbstractStep.project', type: null, filterOptions: [
                'label' => 'global.participative.project.label',
            ])
            ->add(name: 'draft', type: null, filterOptions: ['label' => 'proposal.state.draft'])
            ->add(name: 'published', type: null, filterOptions: ['label' => 'global.published'])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        // $this->setTemplate(
        $list
            ->addIdentifier(name: 'id', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.reply.id'])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/common/author_list_field.html.twig',
            ])
            ->add(name: 'project', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.participative.project.label',
                'template' => '@CapcoAdmin/Proposal/project_list_field.html.twig',
            ])
            ->add(name: 'state', type: null, fieldDescriptionOptions: [
                'mapped' => false,
                'label' => 'global.state',
                'template' => '@CapcoAdmin/Reply/state_list_field.html.twig',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'id', type: null, fieldDescriptionOptions: ['label' => 'admin.fields.reply.id'])
            ->add(name: 'author', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/Reply/author_show_field.html.twig',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: 'status', type: null, fieldDescriptionOptions: [
                'label' => 'global.state',
                'template' => '@CapcoAdmin/Reply/state_show_field.html.twig',
            ])
            ->add(name: 'responses', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reply.responses',
                'template' => '@CapcoAdmin/Reply/responses_show_field.html.twig',
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove(name: 'create');
        $collection->remove(name: 'list');
        $collection->remove(name: 'edit');
    }
}
