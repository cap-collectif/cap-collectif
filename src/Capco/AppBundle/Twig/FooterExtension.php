<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class FooterExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'getFooterLinks', callable: [FooterRuntime::class, 'getFooterLinks']),
            new TwigFunction(name: 'getFooterSocialNetworks', callable: [
                FooterRuntime::class,
                'getFooterSocialNetworks',
            ]),
            new TwigFunction(name: 'getLegalsPages', callable: [FooterRuntime::class, 'getLegalsPages']),
            new TwigFunction(name: 'isNextLinkEnabled', callable: [FooterRuntime::class, 'isNextLinkEnabled']),
        ];
    }
}
