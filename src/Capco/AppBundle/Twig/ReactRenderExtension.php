<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ReactRenderExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                name: 'react_render_component',
                callable: [ReactRenderRuntime::class, 'reactRenderIntlComponent'],
                options: ['is_safe' => ['html']]
            ),
        ];
    }
}
