<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Form\Type\PurifiedTextType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class Oauth2SSOConfigurationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'name', type: PurifiedTextType::class, options: [
                'strip_tags' => true,
            ])
            ->add(child: 'enabled', type: CheckboxType::class)
            ->add(child: 'disconnectSsoOnLogout', type: CheckboxType::class)
            ->add(child: 'accessTokenUrl', type: UrlType::class)
            ->add(child: 'userInfoUrl', type: UrlType::class)
            ->add(child: 'authorizationUrl', type: UrlType::class)
            ->add(child: 'clientId', type: PurifiedTextType::class, options: ['strip_tags' => true])
            ->add(child: 'secret', type: PurifiedTextType::class, options: ['strip_tags' => true])
            ->add(child: 'profileUrl', type: UrlType::class)
            ->add(child: 'logoutUrl', type: UrlType::class)
            ->add(child: 'postLogoutRedirectUri', type: UrlType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Oauth2SSOConfiguration::class,
            'csrf_protection' => false,
        ]);
    }
}
