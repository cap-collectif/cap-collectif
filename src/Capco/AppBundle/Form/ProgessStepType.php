<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\ProgressStep;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProgessStepType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        // 'required' => true
        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'required' => true,
            ])
            ->add(child: 'startAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
            ->add(child: 'endAt', type: DateTimeType::class, options: [
                'widget' => 'single_text',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => ProgressStep::class,
            'csrf_protection' => false,
        ]);
    }
}
