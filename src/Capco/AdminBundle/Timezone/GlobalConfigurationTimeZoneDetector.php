<?php

namespace Capco\AdminBundle\Timezone;

use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Sonata\IntlBundle\Timezone\TimezoneDetectorInterface;

class GlobalConfigurationTimeZoneDetector implements TimezoneDetectorInterface
{
    public function __construct(
        protected SiteParameterResolver $resolver
    ) {}

    public function getTimezone(): string
    {
        return explode(separator: ' ', string: (string) $this->resolver->getValue(key: 'global.timezone'))[0];
    }
}
