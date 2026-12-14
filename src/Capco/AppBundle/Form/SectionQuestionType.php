<?php

namespace Capco\AppBundle\Form;

use Capco\AppBundle\Entity\Questions\SectionQuestion;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SectionQuestionType extends AbstractQuestionType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'level', type: IntegerType::class);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => SectionQuestion::class,
        ]);
    }
}
