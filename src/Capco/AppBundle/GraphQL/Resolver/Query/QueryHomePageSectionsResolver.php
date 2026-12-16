<?php

namespace Capco\AppBundle\GraphQL\Resolver\Query;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Enum\HomePageSectionOrderField;
use Capco\AppBundle\Enum\OrderDirection;
use Capco\AppBundle\Repository\SectionRepository;
use Capco\AppBundle\Toggle\Manager;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class QueryHomePageSectionsResolver implements QueryInterface
{
    public function __construct(
        private readonly SectionRepository $sectionRepository,
        private readonly Manager $toggleManager,
    ) {}

    public function __invoke(Argument $args): ConnectionInterface|Promise
    {
        $enabled = $args->offsetExists(offset: 'enabled') ? $args->offsetGet(offset: 'enabled') : true;
        $orderBy = $args->offsetGet(offset: 'orderBy') ?? [
            'field' => HomePageSectionOrderField::POSITION,
            'direction' => OrderDirection::ASC,
        ];

        $criteria = [];
        if (null !== $enabled) {
            $criteria['enabled'] = $enabled;
        }

        $orderField = $orderBy['field'] ?? HomePageSectionOrderField::POSITION;
        $orderDirection = $orderBy['direction'] ?? OrderDirection::ASC;
        $orderByClause = [
            $this->getOrderByField(field: $orderField) => $orderDirection,
            'id' => OrderDirection::ASC,
        ];

        /** @var array<Section> $allSections */
        $allSections = $this->sectionRepository->findBy(criteria: $criteria, orderBy: $orderByClause);

        $filteredSections = array_filter(
            array: $allSections,
            callback: fn (Section $section) => $this->toggleManager->containsEnabledFeature(features: $section->getAssociatedFeatures() ?? [])
        );
        $search = trim(string: (string) $args->offsetGet(offset: 'search'));
        if ('' !== $search) {
            $filteredSections = self::filterByTitle(sections: $filteredSections, search: $search);
        }

        $total = \count(value: $filteredSections);

        $paginator = new Paginator(fetcher: fn (int $offset, int $limit) => \array_slice(array: $filteredSections, offset: $offset, length: $limit));

        return $paginator->auto(args: $args, total: $total);
    }

    /**
     * The title is translated: like the list, the search reads it in the current locale.
     *
     * @param array<Section> $sections
     *
     * @return array<Section>
     */
    private static function filterByTitle(array $sections, string $search): array
    {
        return array_filter(
            array: $sections,
            callback: fn (Section $section) => false !== mb_stripos(haystack: (string) $section->getTitle(), needle: $search)
        );
    }

    private function getOrderByField(string $field): string
    {
        return match ($field) {
            HomePageSectionOrderField::POSITION => 'position',
            HomePageSectionOrderField::CREATED_AT => 'createdAt',
            HomePageSectionOrderField::UPDATED_AT => 'updatedAt',
            default => 'position',
        };
    }
}
