<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Proposal;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\MoneyType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\PositiveOrZero;

class ProposalNotationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'estimation', type: MoneyType::class, options: [
                'currency' => 'EUR',
                'constraints' => [new PositiveOrZero(groups: ['Notation'])],
            ])
            ->add(child: 'likers', type: null, options: [
                'by_reference' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'data_class' => Proposal::class,
            'csrf_protection' => false,
            'validation_groups' => ['Notation'],
        ]);
    }
}
