<?php

namespace Capco\AppBundle\GraphQL\Resolver\Locale;

use Capco\AppBundle\Repository\LocaleRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class AvailableLocalesQueryResolver implements QueryInterface
{
    public function __construct(
        protected LocaleRepository $localeRepository
    ) {}

    public function __invoke(Argument $args, $viewer): array
    {
        $includeDisabled = $args->offsetGet(offset: 'includeDisabled');
        $isSuperAdmin = $viewer ? $viewer->isSuperAdmin() : false;
        if ($includeDisabled) {
            return $this->localeRepository->findAll(isSuperAdmin: $isSuperAdmin);
        }

        return $this->localeRepository->findPublishedLocales(isSuperAdmin: $isSuperAdmin);
    }
}
