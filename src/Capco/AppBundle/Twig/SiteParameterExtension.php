<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SiteParameterExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                name: 'capco_site_parameter_value',
                callable: [SiteParameterRuntime::class, 'getSiteParameterValue'],
                options: ['is_safe' => ['html']]
            ),
        ];
    }
}
