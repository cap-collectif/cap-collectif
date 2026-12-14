<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ReactIntlExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'intl_locale', callable: [ReactIntlRuntime::class, 'getLocale']),
            new TwigFunction(name: 'intl_timeZone', callable: [ReactIntlRuntime::class, 'getTimeZone']),
        ];
    }
}
