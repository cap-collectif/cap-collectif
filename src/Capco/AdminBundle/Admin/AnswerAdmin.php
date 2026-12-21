<?php

namespace Capco\AdminBundle\Admin;

use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class AnswerAdmin extends CapcoAdmin
{
    /** @var array<string, mixed> */
    protected array $formOptions = [
        'cascade_validation' => true,
    ];

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'title',
    ];

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'title', type: null, options: [
                'label' => 'global.title',
                'required' => false,
            ])
            ->add(name: 'author', type: null, options: [
                'label' => 'global.author',
            ])
            ->add(name: 'body', type: CKEditorType::class, options: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
                'required' => true,
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'edit', 'delete']);
    }
}
