<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;

class AppendixTypeAdmin extends CapcoAdmin
{
    protected ?string $classnameLabel = 'appendix_type';

    /** @var array<string, mixed> */
    protected array $formOptions = [
        'cascade_validation' => true,
    ];

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'title',
    ];

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'title', type: null, filterOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'helpText', type: null, filterOptions: [
                'label' => 'global.help.text',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->addIdentifier(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'helpText', type: null, fieldDescriptionOptions: [
                'label' => 'global.help.text',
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

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'title', type: null, fieldDescriptionOptions: [
                'label' => 'global.title',
            ])
            ->add(name: 'helpText', type: null, fieldDescriptionOptions: [
                'label' => 'global.help.text',
            ])
        ;
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'title', type: null, options: [
                'label' => 'global.title',
                'required' => true,
            ])
            ->add(name: 'helpText', type: null, options: [
                'label' => 'global.help.text',
                'required' => false,
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'delete', 'list', 'edit']);
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/CRUD/edit.html.twig');
    }
}
