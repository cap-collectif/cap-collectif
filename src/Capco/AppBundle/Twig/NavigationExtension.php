<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class NavigationExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'headers_list', callable: [NavigationRuntime::class, 'getHeaders'])];
    }
}
