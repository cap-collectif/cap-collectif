<?php

namespace Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Repository\ProposalAnalysisCommentRepository;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;

class ProposalAnalysisCommentsResolver implements QueryInterface
{
    public function __construct(
        private readonly ProposalAnalysisCommentRepository $proposalAnalysisCommentRepository
    ) {}

    public function __invoke(
        ProposalAnalysis $proposalAnalysis,
        ?Argument $args = null
    ): ConnectionInterface {
        if (!$args) {
            $args = new Argument(rawArguments: ['first' => 0]);
        }

        $comments = $this->proposalAnalysisCommentRepository->findBy(criteria: ['proposalAnalysis' => $proposalAnalysis], orderBy: ['createdAt' => 'DESC']);
        $paginator = new Paginator(fetcher: fn () => $comments);

        $totalCount = $this->proposalAnalysisCommentRepository->countByProposalAnalysis(proposalAnalysis: $proposalAnalysis);

        return $paginator->auto(args: $args, total: $totalCount);
    }
}
