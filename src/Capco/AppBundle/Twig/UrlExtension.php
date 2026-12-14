<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class UrlExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter(name: 'usort', callable: [UrlRuntime::class, 'getUsort']),
            new TwigFilter(name: 'graphql_description', callable: [UrlRuntime::class, 'formatDescription']),
            new TwigFilter(name: 'capco_url', callable: [UrlRuntime::class, 'getObjectUrl']),
            new TwigFilter(name: 'capco_admin_url', callable: [UrlRuntime::class, 'getAdminObjectUrl']),
            new TwigFilter(name: 'capco_developer_type_url', callable: [UrlRuntime::class, 'getDeveloperTypeUrl']),
        ];
    }
}
