<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class FontExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'current_font', callable: [FontRuntime::class, 'getCurrentFont']),
            new TwigFunction(name: 'active_custom_fonts', callable: [FontRuntime::class, 'getCustomActiveFonts']),
            new TwigFunction(name: 'all_custom_fonts', callable: [FontRuntime::class, 'getAllFonts']),
        ];
    }
}
