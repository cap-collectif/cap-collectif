<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Form\Type\RelayNodeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class QuestionnaireStepFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder
            ->add(child: 'questionnaire', type: RelayNodeType::class, options: [
                'class' => Questionnaire::class,
            ])
            ->add(child: 'footer')
            ->add(child: 'footerUsingJoditWysiwyg')
        ;
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => QuestionnaireStep::class,
        ]);
    }
}
