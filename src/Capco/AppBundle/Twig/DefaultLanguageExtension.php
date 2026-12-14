<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class DefaultLanguageExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'capco_default_locale_code', callable: [
                DefaultLanguageRuntime::class,
                'getDefaultLocale',
            ]),
        ];
    }
}
