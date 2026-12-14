<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SiteImageExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                name: 'capco_site_image_media',
                callable: [SiteImageRuntime::class, 'getSiteImageMedia'],
                options: ['is_safe' => ['html']]
            ),
            new TwigFunction(
                name: 'app_logo_url',
                callable: [SiteImageRuntime::class, 'getAppLogoUrl'],
                options: ['is_safe' => ['html']]
            ),
        ];
    }
}
