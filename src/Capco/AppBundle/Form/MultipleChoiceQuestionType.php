<?php

namespace Capco\AppBundle\Form;

use Capco\AdminBundle\Form\QuestionValidationRuleType;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MultipleChoiceQuestionType extends AbstractQuestionType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder
            ->add(child: 'randomQuestionChoices', type: CheckboxType::class)
            ->add(child: 'groupedResponsesEnabled')
            ->add(child: 'responseColorsDisabled')
            ->add(child: 'otherAllowed', type: CheckboxType::class)
            ->add(child: 'validationRule', type: QuestionValidationRuleType::class)
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'allow_extra_fields' => true, // `choices` is handled in QuestionPersisterTrait.
            'csrf_protection' => false,
            'prototype' => false,
            'data_class' => MultipleChoiceQuestion::class,
        ]);
    }
}
