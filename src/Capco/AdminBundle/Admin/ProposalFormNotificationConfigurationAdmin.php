<?php

namespace Capco\AdminBundle\Admin;

use Sonata\AdminBundle\Form\FormMapper;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

class ProposalFormNotificationConfigurationAdmin extends AbstractAdmin
{
    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'onCreate', type: CheckboxType::class, options: [
                'label' => 'proposal_form.notifications.on_create',
                'required' => false,
            ])
            ->add(name: 'onUpdate', type: CheckboxType::class, options: [
                'label' => 'global.modified',
                'required' => false,
            ])
            ->add(name: 'onDelete', type: CheckboxType::class, options: [
                'label' => 'global.deleted.feminine',
                'required' => false,
            ])
            ->end()
        ;
    }
}
