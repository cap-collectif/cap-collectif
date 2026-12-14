<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\OpinionVersion;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class OpinionVersionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'title', type: TextType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
                'constraints' => [
                    new Assert\NotNull(),
                    new Assert\NotBlank(),
                    new Assert\Length(exactly: ['min' => 2]),
                ],
            ])
            ->add(child: 'body', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'user',
                'constraints' => [
                    new Assert\NotNull(),
                    new Assert\NotBlank(),
                    new Assert\Length(exactly: ['min' => 2]),
                ],
            ])
            ->add(child: 'bodyUsingJoditWysiwyg')
            ->add(child: 'comment', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'user',
                'constraints' => [
                    new Assert\NotNull(),
                    new Assert\NotBlank(),
                    new Assert\Length(exactly: ['min' => 2]),
                ],
            ])
            ->add(child: 'commentUsingJoditWysiwyg')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => OpinionVersion::class,
            'csrf_protection' => false,
            'translation_domain' => 'CapcoAppBundle',
        ]);
    }
}
