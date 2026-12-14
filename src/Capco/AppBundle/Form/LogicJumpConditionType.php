<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\MultipleChoiceQuestionLogicJumpCondition;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LogicJumpConditionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add(child: 'id')
            ->add(child: 'position')
            ->add(child: 'operator')
            ->add(child: 'question', type: RelayNodeType::class, options: ['class' => AbstractQuestion::class])
            ->add(child: 'value')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => MultipleChoiceQuestionLogicJumpCondition::class,
            'allow_extra_fields' => true,
        ]);
    }
}
