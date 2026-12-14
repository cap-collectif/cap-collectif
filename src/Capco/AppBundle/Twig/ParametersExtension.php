<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ParametersExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'is_feature_enabled', callable: [
                ParametersRuntime::class,
                'getIsFeatureEnabled',
            ]),
            new TwigFunction(name: 'has_feature_enabled', callable: [
                ParametersRuntime::class,
                'getHasFeatureEnabled',
            ]),
            new TwigFunction(name: 'features_list', callable: [ParametersRuntime::class, 'getFeatures']),
            new TwigFunction(name: 'features_flags_for_relay', callable: [
                ParametersRuntime::class,
                'getFeaturesFlagsForRelay',
            ]),
            new TwigFunction(name: 'site_parameters_list', callable: [
                ParametersRuntime::class,
                'getSiteParameters',
            ]),
            new TwigFunction(name: 'availableLocales', callable: [ParametersRuntime::class, 'getAvailableLocales']),
        ];
    }
}
