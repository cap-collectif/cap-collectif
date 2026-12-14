<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Reporting;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\Type\ModelAutocompleteType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\DoctrineORMAdminBundle\Filter\ModelFilter;

class ReportingAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'reporting';

    public function getFeatures(): array
    {
        return ['reporting'];
    }

    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add(name: 'status', type: null, filterOptions: [
                'label' => 'admin.fields.reporting.status',
            ])
            ->add(name: 'Opinion', type: null, filterOptions: [
                'label' => 'admin.fields.reporting.opinion',
            ])
            ->add(name: 'Source', type: null, filterOptions: [
                'label' => 'admin.fields.reporting.source',
            ])
            ->add(name: 'Argument', type: null, filterOptions: [
                'label' => 'global.argument.label',
            ])
            ->add(name: 'Comment', type: null, filterOptions: [
                'label' => 'global.comment',
            ])
            ->add(
                name: 'Reporter',
                type: ModelFilter::class,
                filterOptions: [
                    'field_type' => ModelAutocompleteType::class,
                    'field_options' => [
                        'property' => 'username',
                    ],
                    'label' => 'global.author',
                ],
            )
            ->add(name: 'createdAt', type: null, filterOptions: [
                'label' => 'global.creation',
            ])
            ->add(name: 'isArchived', type: null, filterOptions: [
                'label' => 'admin.fields.reporting.is_archived',
            ])
        ;
    }

    protected function configureListFields(ListMapper $list): void
    {
        // $this->setTemplate(
        $list
            ->addIdentifier(name: 'object', type: null, fieldDescriptionOptions: [
                'label' => 'global.contribution',
                'template' => '@CapcoAdmin/Reporting/object_list_field.html.twig',
                'mapped' => false,
            ])
            ->add(name: 'type', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.type',
                'template' => '@CapcoAdmin/Reporting/type_list_field.html.twig',
                'mapped' => false,
            ])
            ->add(name: 'status', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.status',
                'template' => '@CapcoAdmin/Reporting/status_list_field.html.twig',
                'statusLabels' => Reporting::$statusesLabels,
            ])
            ->add(name: 'isArchived', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.is_archived',
                'editable' => true,
            ])
            ->add(name: 'Reporter', type: null, fieldDescriptionOptions: [
                'label' => 'global.author',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.creation',
            ])
            ->add(name: '_action', type: 'actions', fieldDescriptionOptions: [
                'actions' => [
                    'show' => [],
                ],
            ])
        ;
    }

    protected function configureShowFields(ShowMapper $show): void
    {
        $show
            ->add(name: 'relatedObject', type: null, fieldDescriptionOptions: [
                'label' => 'global.contribution',
                'template' => '@CapcoAdmin/Reporting/object_show_field.html.twig',
                'mapped' => false,
            ])
            //            ->add('type', null, [
            //                'label' => 'admin.fields.reporting.type',
            //                'template' => '@CapcoAdmin/Reporting/type_show_field.html.twig',
            //                'mapped' => false,
            //            ])
            ->add(name: 'status', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.status',
                'template' => '@CapcoAdmin/Reporting/status_show_field.html.twig',
                'statusLabels' => Reporting::$statusesLabels,
            ])
            ->add(name: 'body', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.body',
                'template' => '@CapcoAdmin/Reporting/body_show_field.html.twig',
            ])
            ->add(name: 'isArchived', type: null, fieldDescriptionOptions: [
                'label' => 'admin.fields.reporting.is_archived',
                'editable' => true,
            ])
            ->add(name: 'Reporter', type: null, fieldDescriptionOptions: [
                'label' => 'global.author',
                'template' => '@CapcoAdmin/Reporting/reporter_show_field.html.twig',
            ])
            ->add(name: 'createdAt', type: null, fieldDescriptionOptions: [
                'label' => 'global.creation',
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove(name: 'create');
        $collection->remove(name: 'edit');
        $collection->remove(name: 'delete');
        $collection->remove(name: 'list');
        $collection->add(name: 'archive', pattern: $this->getRouterIdParameter() . '/archive');
        $collection->add(name: 'disable', pattern: $this->getRouterIdParameter() . '/disable');
        $collection->add(name: 'trash', pattern: $this->getRouterIdParameter() . '/trash');
    }
}
