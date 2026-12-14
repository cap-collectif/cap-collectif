<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SiteColorExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                name: 'capco_site_color_value',
                callable: [SiteColorRuntime::class, 'getSiteColorValue'],
                options: ['is_safe' => ['html']]
            ),
        ];
    }
}
