<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class SiteFaviconExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'site_favicons', callable: [SiteFaviconRuntime::class, 'getSiteFavicons'])];
    }
}
