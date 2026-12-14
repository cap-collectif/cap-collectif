<?php

namespace Capco\AppBundle\Form\EventListener;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TranslationType extends AbstractType
{
    public function __construct(
        private readonly TranslationTypeSubscriber $subscriber
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventSubscriber(subscriber: $this->subscriber);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(defaults: [
            'fields' => [],
            'excluded_fields' => [],
            'fields_options' => [],
        ]);
    }
}
