<?php

namespace Capco\AppBundle\Form\Step;

use Capco\AppBundle\Entity\Steps\PresentationStep;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PresentationStepFormType extends AbstractStepFormType
{
    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'csrf_protection' => false,
            'data_class' => PresentationStep::class,
        ]);
    }
}
