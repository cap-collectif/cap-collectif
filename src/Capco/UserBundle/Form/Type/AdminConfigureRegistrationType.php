<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Entity\RegistrationForm;
use Capco\AppBundle\Form\TranslationCollectionType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AdminConfigureRegistrationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'translations', type: TranslationCollectionType::class, options: [
                'fields' => ['id', 'locale', 'topText', 'bottomText'],
            ])
            ->add(child: 'domains', type: CollectionType::class, options: [
                'allow_add' => true,
                'allow_delete' => true,
                'entry_type' => EmailDomainType::class,
                'by_reference' => false,
                'required' => false,
            ])
            ->add(child: 'bottomTextDisplayed', type: null, options: ['required' => false])
            ->add(child: 'bottomText', type: null, options: ['required' => false])
            ->add(child: 'topTextDisplayed', type: null, options: ['required' => false])
            ->add(child: 'topText', type: null, options: ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => RegistrationForm::class,
        ]);
    }
}
