<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Organization\Organization;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrganizationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['title', 'body', 'locale'],
                'fields_options' => [
                    'body' => [
                        'purify_html' => true,
                        'purify_html_profile' => 'admin',
                    ],
                ],
            ])
            ->add(child: 'logo', type: EntityType::class, options: [
                'class' => Media::class,
            ])
            ->add(child: 'banner', type: EntityType::class, options: [
                'class' => Media::class,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Organization::class,
            'csrf_protection' => false,
        ]);
    }
}
