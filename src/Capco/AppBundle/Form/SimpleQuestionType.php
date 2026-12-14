<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SimpleQuestionType extends AbstractQuestionType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'isRangeBetween', type: CheckboxType::class, options: ['required' => false]);
        $builder->add(child: 'rangeMin', type: NumberType::class, options: ['required' => false]);
        $builder->add(child: 'rangeMax', type: NumberType::class, options: ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: ['csrf_protection' => false, 'data_class' => SimpleQuestion::class]);
    }
}
