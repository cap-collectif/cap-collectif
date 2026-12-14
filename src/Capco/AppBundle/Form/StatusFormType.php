<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Form\Step\AbstractStepFormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class StatusFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'color')
            ->add(child: 'name')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => Status::class,
        ]);
    }
}
