<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\Requirement;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Show\ShowMapper;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class RequirementAdmin extends CapcoAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'position',
    ];

    /** @var array<string, mixed> */
    protected array $formOptions = [
        'cascade_validation' => true,
    ];

    // Fields to be shown on create/edit forms
    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'position', type: null, options: [
                'label' => 'global.position',
            ])
            ->add(name: 'type', type: ChoiceType::class, options: [
                'choices' => array_flip(array: Requirement::$requirementsLabels),
                'label' => 'group.title',
                'required' => true,
                'translation_domain' => 'CapcoAppBundle',
                'attr' => [
                    'class' => 'select-type',
                    'placeholder' => 'help-text-for-reason-for-collection-field',
                ],
            ])
            ->add(name: 'label', type: null, options: [
                'label' => 'label',
                'required' => false,
                'attr' => [
                    'placeholder' => 'i-certify-that-i-am-over-16-years-old',
                    'disabled' => true,
                    'class' => 'checkbox-label',
                ],
            ])
        ;
    }

    // Fields to be shown on show page
    protected function configureShowFields(ShowMapper $show): void {}

    // Fields to be shown on filter forms
    protected function configureDatagridFilters(DatagridMapper $filter): void {}

    // Fields to be shown on lists
    protected function configureListFields(ListMapper $list): void {}
}
