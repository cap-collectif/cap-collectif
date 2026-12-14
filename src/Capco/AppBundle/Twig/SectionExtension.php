<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class SectionExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter(name: 'capco_is_first_section', callable: [SectionRuntime::class, 'isFirstSection']),
            new TwigFilter(name: 'capco_is_last_section', callable: [SectionRuntime::class, 'isLastSection']),
        ];
    }
}
