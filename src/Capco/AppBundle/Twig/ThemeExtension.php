<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ThemeExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'themes_list', callable: [ThemeRuntime::class, 'listThemes'])];
    }
}
