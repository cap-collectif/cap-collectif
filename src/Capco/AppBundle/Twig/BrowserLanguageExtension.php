<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class BrowserLanguageExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'get_browser_language', callable: [
                BrowserLanguageRuntime::class,
                'getBrowserLanguage',
            ]),
        ];
    }
}
