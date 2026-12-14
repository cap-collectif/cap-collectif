<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Steps\RankingStep;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class RankingStepFormType extends AbstractStepFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->add(child: 'nbOpinionsToDisplay')->add(child: 'nbVersionsToDisplay');
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => RankingStep::class,
        ]);
    }
}
