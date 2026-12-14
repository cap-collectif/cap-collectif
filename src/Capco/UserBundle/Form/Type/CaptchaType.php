<?php

namespace Capco\UserBundle\Form\Type;

use Capco\AppBundle\Validator\Constraints\CaptchaConstraint;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CaptchaType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(defaults: [
            'mapped' => false,
            'required' => true,
            'compound' => false,
            'constraints' => [new CaptchaConstraint(options: ['groups' => ['registration']])],
        ]);
    }
}
