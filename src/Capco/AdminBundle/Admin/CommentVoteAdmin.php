<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;

class CommentVoteAdmin extends AbstractAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'DESC', '_sort_by' => 'createdAt'];

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'createdAt', type: null, filterOptions: ['label' => 'global.creation'])
            ->add(name: 'comment', type: null, filterOptions: ['label' => 'global.comment'])
            ->add(name: 'user', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'admin.fields.comment_vote.voter',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'comment', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.comment'])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'admin.fields.comment_vote.voter'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: ['actions' => ['show' => []]])
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'comment', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.comment'])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'admin.fields.comment_vote.voter'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove(name: 'delete');
        $collection->remove(name: 'create');
        $collection->remove(name: 'edit');
    }
}
