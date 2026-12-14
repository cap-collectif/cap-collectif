<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Form\Type\RelayGlobalIdType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RequirementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id', type: RelayGlobalIdType::class)
            ->add(child: 'type')
            ->add(child: 'optional', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'label', type: null, options: ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => Requirement::class,
        ]);
    }
}
