<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\OpinionAppendix;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AppendixType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'body', type: TextType::class, options: [
                'required' => false,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'appendixType', type: null, options: [
                'required' => true,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => OpinionAppendix::class,
            'csrf_protection' => false,
        ]);
    }
}
