<?php

namespace Capco\AppBundle\GraphQL\Resolver\Questionnaire;

use Capco\AppBundle\Enum\QuestionnaireOrderField;
use Capco\AppBundle\Repository\QuestionnaireRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Psr\Log\LoggerInterface;

class QuestionnaireOwnerQuestionnairesResolver implements QueryInterface
{
    public function __construct(
        private readonly QuestionnaireRepository $questionnaireRepository,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Argument $args, User $viewer): ConnectionInterface
    {
        $query = $args->offsetGet(offset: 'query');
        $orderByField = QuestionnaireOrderField::SORT_FIELD[$args->offsetGet(offset: 'orderBy')['field']];
        $orderByDirection = $args->offsetGet(offset: 'orderBy')['direction'];
        $affiliations = $args->offsetGet(offset: 'affiliations') ?? [];
        $availableOnly = $args->offsetGet(offset: 'availableOnly') ?? null;
        $types = $args->offsetGet(offset: 'types') ?? null;

        $paginator = new Paginator(fetcher: fn (?int $offset, ?int $limit) => $this->questionnaireRepository->getAll(
            offset: $offset,
            limit: $limit,
            affiliations: $affiliations,
            user: $viewer,
            query: $query,
            orderByField: $orderByField,
            orderByDirection: $orderByDirection,
            availableOnly: $availableOnly,
            types: $types
        ));

        $totalCount = $this->questionnaireRepository->getAllCount(
            offset: null,
            limit: null,
            affiliations: $affiliations,
            user: $viewer,
            query: $query,
            orderByField: $orderByField,
            orderByDirection: $orderByDirection,
            availableOnly: $availableOnly,
            types: $types
        );

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
