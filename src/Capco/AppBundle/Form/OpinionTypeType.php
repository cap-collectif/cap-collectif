<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\OpinionType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OpinionTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'empty_data' => '',
            ])
            ->add(child: 'description', type: TextType::class, options: [
                'empty_data' => '',
            ])
            ->add(child: 'subtitle', type: TextType::class, options: [
                'empty_data' => '',
            ])
            ->add(child: 'position')
            ->add(child: 'isEnabled')
            ->add(child: 'sourceable')
            ->add(child: 'versionable')
            ->add(child: 'defaultFilter')
            ->add(child: 'votesHelpText')
            ->add(child: 'color')
            ->add(child: 'consultation', type: EntityType::class, options: ['class' => Consultation::class])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => OpinionType::class,
        ]);
    }
}
