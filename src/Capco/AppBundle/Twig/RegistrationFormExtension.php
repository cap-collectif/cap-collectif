<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class RegistrationFormExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'registration_form_serialize', callable: [
                RegistrationFormRuntime::class,
                'serializeFields',
            ]),
        ];
    }
}
