<?php

namespace Capco\AppBundle\GraphQL\Resolver\GlobalSettings;

use Capco\AppBundle\SiteParameter\TimezoneChoices;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class GlobalSettingsTimezonesQueryResolver implements QueryInterface
{
    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function __invoke(): array
    {
        $timezones = [];
        foreach (TimezoneChoices::getChoices() as $label => $value) {
            $timezones[] = ['label' => (string) $label, 'value' => $value];
        }

        return $timezones;
    }
}
