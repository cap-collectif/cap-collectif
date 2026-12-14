<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\AbstractLogicJumpCondition;
use Capco\AppBundle\Entity\LogicJump;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LogicJumpType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'position')
            ->add(child: 'origin', type: RelayNodeType::class, options: ['class' => AbstractQuestion::class])
            ->add(child: 'destination', type: RelayNodeType::class, options: ['class' => AbstractQuestion::class])
            ->add(child: 'conditions', type: CollectionType::class, options: [
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'entry_type' => LogicJumpConditionType::class,
                'delete_empty' => static fn (?AbstractLogicJumpCondition $condition = null) => null === $condition
                    || null === $condition->getOperator(),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['csrf_protection' => false, 'data_class' => LogicJump::class]);
    }
}
