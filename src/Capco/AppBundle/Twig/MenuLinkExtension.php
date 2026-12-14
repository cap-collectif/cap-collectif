<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class MenuLinkExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'menu_url', callable: [MenuLinkRuntime::class, 'getMenuUrl'])];
    }
}
