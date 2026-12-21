<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\OpinionVote;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelAutocompleteType;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelAutocompleteFilter;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class OpinionVoteAdmin extends AbstractAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'ASC', '_sort_by' => 'opinion.title'];

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'opinion', type: null, filterOptions: ['label' => 'global.proposal'])
            ->add(name: 'user', type: ModelAutocompleteFilter::class, filterOptions: [
                'field_options' => [
                    'label' => 'global.author',
                    'property' => 'email,username',
                    'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
                ],
            ])
            ->add(name: 'value', type: null, filterOptions: ['label' => 'global.value'])
            ->add(name: 'updatedAt', type: null, filterOptions: ['label' => 'global.maj'])
            ->add(name: 'createdAt', type: null, filterOptions: ['label' => 'global.creation'])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add(name: 'opinion', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.proposal'])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.author'])
            ->add(name: 'value', type: null, fieldDescriptionOptions: [
                'label' => 'global.value',
                'template' => '@CapcoAdmin/OpinionVote/value_list_field.html.twig',
                'labels' => OpinionVote::$voteTypesLabels,
                'styles' => OpinionVote::$voteTypesStyles,
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'actions' => ['show' => [], 'edit' => [], 'delete' => []],
            ])
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'opinion', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.proposal'])
            ->add(name: 'user', type: ModelType::class, fieldDescriptionOptions: ['label' => 'global.author'])
            ->add(name: 'value', type: null, fieldDescriptionOptions: [
                'label' => 'global.value',
                'template' => '@CapcoAdmin/OpinionVote/value_show_field.html.twig',
                'labels' => OpinionVote::$voteTypesLabels,
                'styles' => OpinionVote::$voteTypesStyles,
            ])
            ->add(name: 'updatedAt', type: null, fieldDescriptionOptions: ['label' => 'global.maj'])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: ['label' => 'global.creation'])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'opinion', type: ModelType::class, options: ['label' => 'global.proposal'])
            ->add(name: 'user', type: ModelAutocompleteType::class, options: [
                'label' => 'global.author',
                'property' => 'username,email',
                'to_string_callback' => fn ($entity) => $entity->getEmail() . ' - ' . $entity->getUsername(),
            ])
            ->add(name: 'value', type: ChoiceType::class, options: [
                'label' => 'global.value',
                'choices' => OpinionVote::$voteTypesLabels,
                'translation_domain' => 'CapcoAppBundle',
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove(name: 'create');
    }
}
