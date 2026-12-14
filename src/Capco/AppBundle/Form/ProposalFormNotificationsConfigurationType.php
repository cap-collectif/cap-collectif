<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\NotificationsConfiguration\ProposalFormNotificationConfiguration;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProposalFormNotificationsConfigurationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'onCreate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onUpdate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onDelete', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onCommentCreate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onCommentUpdate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onCommentDelete', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onProposalNewsCreate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onProposalNewsUpdate', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'onProposalNewsDelete', type: CheckboxType::class, options: ['required' => false])
            ->add(child: 'email', type: EmailType::class, options: ['required' => false])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => ProposalFormNotificationConfiguration::class,
            'csrf_protection' => false,
        ]);
    }
}
