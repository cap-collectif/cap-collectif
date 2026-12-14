<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\EventRegistration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class EventRegistrationType extends AbstractType
{
    private $user;

    public function __construct(TokenStorageInterface $token)
    {
        $this->user = $token->getToken() ? $token->getToken()->getUser() : null;
    }

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        if ($options['registered']) {
            $builder->add(child: 'submit', type: SubmitType::class, options: [
                'label' => 'event_registration.unsubscribe',
                'attr' => ['class' => 'btn  btn-danger  btn-block'],
            ]);

            return;
        }

        if (null !== $this->user && \is_object(value: $this->user)) {
            $builder
                ->add(child: 'private', type: null, options: [
                    'required' => false,
                    'label' => 'make-my-registration-anonymous',
                ])
                ->add(child: 'submit', type: SubmitType::class, options: [
                    'label' => 'global.register',
                    'attr' => ['class' => 'btn btn-success btn-block'],
                ])
            ;

            return;
        }

        $builder
            ->add(child: 'username', type: null, options: [
                'label' => 'global.name',
            ])
            ->add(child: 'email', type: null, options: [
                'label' => 'global.email',
            ])
            ->add(child: 'private', type: null, options: [
                'required' => false,
                'label' => 'make-my-registration-anonymous',
            ])
            ->add(child: 'submit', type: SubmitType::class, options: [
                'label' => 'global.register',
                'attr' => ['class' => 'btn  btn-success  btn-block'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => EventRegistration::class,
            'translation_domain' => 'CapcoAppBundle',
            'registered' => false,
            'adminAuthorizeDataTransferTradKey' => 'privacy-policy-accepted-2',
        ]);
    }
}
