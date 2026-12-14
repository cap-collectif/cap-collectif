<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Form\Type\PurifiedTextType;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Entity\UserType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PublicDataType extends AbstractType
{
    public function __construct(
        private readonly Manager $toggleManager
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'twitterUrl', type: UrlType::class)
            ->add(child: 'instagramUrl', type: UrlType::class)
            ->add(child: 'facebookUrl', type: UrlType::class)
            ->add(child: 'linkedInUrl', type: UrlType::class)
            ->add(child: 'username', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
                'required' => true,
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
            ->add(child: 'neighborhood')
            ->add(child: 'media')
            ->add(child: 'profilePageIndexed', type: CheckboxType::class, options: [
                'label_attr' => ['style' => 'font-weight: normal; color: #000000'],
            ])
            ->add(child: 'websiteUrl', type: UrlType::class)
            ->add(child: 'biography', type: TextareaType::class, options: [
                'purify_html' => true,
                'purify_html_profile' => 'admin',
            ])
        ;
        if ($this->toggleManager->isActive(name: 'user_type')) {
            $builder->add(child: 'userType', type: RelayNodeType::class, options: [
                'required' => false,
                'class' => UserType::class,
                'empty_data' => null,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => User::class,
            'csrf_protection' => false,
        ]);
    }
}
