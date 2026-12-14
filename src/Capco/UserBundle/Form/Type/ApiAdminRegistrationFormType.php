<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ApiAdminRegistrationFormType extends ApiRegistrationFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'username', type: PurifiedTextType::class, options: [
            'required' => true,
            'purify_html' => true,
            'strip_tags' => true,
            'purify_html_profile' => 'admin',
        ]);
        $builder->add(child: 'email', type: EmailType::class, options: ['required' => true]);
        $builder->add(child: 'roles', type: CollectionType::class, options: ['entry_type' => TextType::class]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions(resolver: $resolver);
        $resolver->setDefaults(defaults: ['validation_groups' => ['registrationAdmin']]);
    }
}
