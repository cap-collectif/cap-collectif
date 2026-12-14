<?php

namespace Capco\AppBundle\Form;

use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProposalAdminType extends ProposalType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(child: 'estimation', type: MoneyType::class, options: [
                'currency' => 'EUR',
            ])
            ->add(child: 'likers', type: null, options: [
                'by_reference' => false,
            ])
        ;

        parent::buildForm(builder: $builder, options: $options);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions(resolver: $resolver);
        $resolver->setDefaults(defaults: [
            'proposalHasParticipant' => false,
        ]);
    }
}
