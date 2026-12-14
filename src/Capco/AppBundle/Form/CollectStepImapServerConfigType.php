<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\CollectStepImapServerConfig;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CollectStepImapServerConfigType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'collectStep', type: RelayNodeType::class, options: ['class' => CollectStep::class])
            ->add(child: 'serverUrl', type: TextType::class)
            ->add(child: 'folder', type: TextType::class)
            ->add(child: 'email', type: TextType::class)
            ->add(child: 'password', type: TextType::class)
        ;

        $currentPassword = '';
        $builder->addEventListener(eventName: FormEvents::PRE_SET_DATA, listener: function (FormEvent $event) use (&$currentPassword) {
            $config = $event->getData();
            if ($config && $config->getId()) {
                $currentPassword = $config->getPassword();
            }
        });

        $builder->addEventListener(eventName: FormEvents::PRE_SUBMIT, listener: function (FormEvent $event) use (&$currentPassword) {
            $data = $event->getData();

            if ('****' === $data['password']) {
                $data['password'] = $currentPassword;
                $event->setData(data: $data);
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'data_class' => CollectStepImapServerConfig::class,
            'csrf_protection' => false,
        ]);
    }
}
