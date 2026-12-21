<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class OpinionTypeAppendixTypeAdmin extends CapcoAdmin
{
    /** @var array<string, mixed> */
    protected array $formOptions = [
        'cascade_validation' => true,
    ];

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'position',
    ];

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
            ])
            ->add(name: 'appendixType', type: ModelType::class, options: [
                'label' => 'admin.fields.opiniontype_appendixtype.appendix_type',
                'required' => true,
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'edit', 'delete', 'show']);
    }
}
