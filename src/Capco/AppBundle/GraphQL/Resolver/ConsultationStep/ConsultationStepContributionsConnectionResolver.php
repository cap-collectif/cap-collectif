<?php

namespace Capco\AppBundle\GraphQL\Resolver\ConsultationStep;

use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Search\OpinionSearch;
use Capco\AppBundle\Search\Search;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ConsultationStepContributionsConnectionResolver implements QueryInterface
{
    public function __construct(
        private readonly OpinionSearch $opinionSearch,
        private readonly OpinionRepository $opinionRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly ArgumentRepository $argumentRepository,
        private readonly OpinionVersionRepository $opinionVersionRepository
    ) {}

    public function __invoke(
        ConsultationStep $consultationStep,
        Argument $args,
        $viewer,
        RequestStack $request
    ): ConnectionInterface {
        $field = $args->offsetGet(offset: 'orderBy')['field'];
        $direction = $args->offsetGet(offset: 'orderBy')['direction'];
        $includeTrashed = $args->offsetGet(offset: 'includeTrashed');
        $totalCount = $this->getConsultationStepContributionsTotalCount(
            step: $consultationStep,
            includeTrashed: $includeTrashed
        );
        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, $limit) use (
            $includeTrashed,
            $direction,
            $field,
            $consultationStep,
            $viewer,
            $request
        ) {
            $order = OpinionSearch::findOrderFromFieldAndDirection(field: $field, direction: $direction);
            $filters = [
                'step.id' => $consultationStep->getId(),
                'trashed' => false,
                'published' => true,
            ];
            $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

            if ($includeTrashed) {
                unset($filters['trashed']);
            }

            return $this->opinionSearch->getByCriteriaOrdered(
                filters: $filters,
                order: $order,
                limit: $limit,
                cursor: $cursor,
                viewer: $viewer,
                seed: $seed
            );
        });
        $connection = $paginator->auto(args: $args);
        $connection->setTotalCount(totalCount: $totalCount);

        return $connection;
    }

    private function getConsultationStepContributionsTotalCount(
        ConsultationStep $step,
        bool $includeTrashed = false
    ): int {
        $totalCount = 0;

        $totalCount += $this->opinionRepository->countPublishedContributionsByStep(cs: $step);

        $totalCount += $this->argumentRepository->countPublishedArgumentsByStep(cs: $step);

        $totalCount += $this->opinionVersionRepository->countPublishedOpinionVersionByStep(cs: $step);

        $totalCount += $this->sourceRepository->countPublishedSourcesByStep(cs: $step);

        if ($includeTrashed) {
            $totalCount += $this->opinionRepository->countTrashedContributionsByStep(cs: $step);
            $totalCount += $this->argumentRepository->countTrashedArgumentsByStep(cs: $step);
            $totalCount += $this->opinionVersionRepository->countTrashedOpinionVersionByStep(cs: $step);
            $totalCount += $this->sourceRepository->countTrashedSourcesByStep(cs: $step);
        }

        return $totalCount;
    }
}
