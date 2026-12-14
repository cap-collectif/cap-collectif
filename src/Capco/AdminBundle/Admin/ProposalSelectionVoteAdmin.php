<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;

class ProposalSelectionVoteAdmin extends AbstractAdmin
{
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'createdAt', type: null, filterOptions: ['label' => 'global.creation'])
            ->add(name: 'proposal', type: null, filterOptions: ['label' => 'admin.fields.opinion_vote.opinion'])
            ->add(name: 'selectionStep', type: null, filterOptions: ['label' => 'admin.fields.selection.selection_step'])
            ->add(name: 'user', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity, $property) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'proposal', type: ModelType::class, fieldDescriptionOptions: ['label' => 'admin.fields.proposal'])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.author'])
            ->add(name: 'collectStep', type: ModelType::class, fieldDescriptionOptions: ['label' => 'admin.fields.step'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
            ->add(name: 'private', type: null, fieldDescriptionOptions: ['label' => 'admin.global.private'])
            ->add(name: 'username', type: null, fieldDescriptionOptions: ['label' => 'admin.global.username'])
            ->add(name: 'email', type: null, fieldDescriptionOptions: ['label' => 'admin.global.email'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: ['actions' => ['show' => []]])
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'proposal', type: ModelType::class, fieldDescriptionOptions: [
                'label' => 'global.argument.label',
            ])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.author'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove(name: 'create');
        $collection->remove(name: 'edit');
    }
}
