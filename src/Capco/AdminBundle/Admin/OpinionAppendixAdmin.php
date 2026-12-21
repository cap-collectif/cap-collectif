<?php

namespace Capco\AdminBundle\Admin;

use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class OpinionAppendixAdmin extends AbstractAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'type',
    ];

    protected function configureFormFields(FormMapper $form): void
    {
        $subject = $this->getSubject();

        $form
            ->add(name: 'type', type: TextType::class, options: [
                'label' => 'global.type',
                'mapped' => false,
                'data' => $subject->getAppendixType(),
                'attr' => [
                    'read-only' => true,
                    'disabled' => true,
                ],
            ])
            ->add(name: 'appendixType', type: HiddenType::class, options: [
                'property_path' => 'appendixType.id',
            ])
            ->add(name: 'body', type: CKEditorType::class, options: [
                'label' => 'global.contenu',
                'config_name' => 'admin_editor',
                'required' => false,
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['create', 'delete', 'edit', 'show']);
    }
}
