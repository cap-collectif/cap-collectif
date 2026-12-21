<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Enum\ProposalAssignmentErrorCode;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalAnalysisRepository;
use Capco\AppBundle\Repository\ProposalAnalystRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class RevokeAnalystsToProposalsMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ConnectionBuilderInterface $builder,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProposalAnalystRepository $proposalAnalystRepository,
        private readonly ProposalAnalysisRepository $proposalAnalysisRepository,
        private readonly LoggerInterface $logger,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Arg $input, $viewer): array
    {
        $this->formatInput(input: $input);
        $this->preventNullableViewer(viewer: $viewer);

        $proposalIds = $input->offsetGet(offset: 'proposalIds');
        $analystIds = $input->offsetGet(offset: 'analystIds');
        $proposals = $this->globalIdResolver->resolveTypeByIds(uuidOrGlobalIds: $proposalIds, userOrAnon: $viewer, type: 'Proposal');
        if (null === $proposals) {
            throw new UserError(message: 'Access denied to this field.');
        }
        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        $analysts
            = $analystIds && \count(value: $analystIds) > 0
                ? $this->globalIdResolver->resolveTypeByIds(uuidOrGlobalIds: $analystIds, userOrAnon: $viewer, type: 'User')
                : [];
        if (null === $analysts) {
            throw new UserError(message: 'Access denied to this field.');
        }

        foreach ($proposals as $proposal) {
            if (
                !$this->authorizationChecker->isGranted(
                    ProposalAnalysisRelatedVoter::ASSIGN_ANALYST,
                    $proposal
                )
            ) {
                return $this->buildPayload(
                    proposalConnexion: $connection,
                    viewer: $viewer,
                    errorMessage: ProposalAssignmentErrorCode::ACCESS_DENIED_TO_ASSIGN_ANALYST
                );
            }
        }

        // Check if viewer is not analyst in proposal list
        if (
            $this->isViewerAnalystOfProposals(proposals: $proposals, viewer: $viewer)
            && !($viewer->isAdmin() || $viewer->isSuperAdmin())
            && \in_array(needle: GlobalId::toGlobalId(type: 'User', id: $viewer->getId()), haystack: $analystIds, strict: true)
        ) {
            return $this->buildPayload(
                proposalConnexion: $connection,
                viewer: $viewer,
                errorMessage: ProposalAssignmentErrorCode::CANT_REVOKE_YOURSELF
            );
        }

        if ($this->someProposalsGotProposalAnalysis(proposals: $proposals, analyzers: $analysts) && !$viewer->isAdmin()) {
            $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
            $connection->setTotalCount(totalCount: \count(value: $proposals));

            return $this->buildPayload(
                proposalConnexion: $connection,
                viewer: $viewer,
                errorMessage: ProposalAssignmentErrorCode::IN_PROGRESS_ANALYSIS_REVOKE_ANALYST_DENIED
            );
        }

        if (empty($analysts)) {
            try {
                $this->revokeAllAnalystsFromProposals(proposals: $proposals, viewer: $viewer);
                $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
                $connection->setTotalCount(totalCount: \count(value: $proposals));

                return $this->buildPayload(proposalConnexion: $connection, viewer: $viewer);
            } catch (\Exception $exception) {
                $this->logger->error(message: __METHOD__ . ' : ' . $exception->getMessage());
            }
        } else {
            $this->revokeAnalystsFromProposalsAndAnalysts(proposals: $proposals, analysts: $analysts, viewer: $viewer);
        }

        foreach ($analysts as $analyst) {
            $message = [
                'assigned' => $analyst->getId(),
                'proposals' => [],
            ];
            foreach ($proposals as $proposal) {
                $message['proposals'][] = $proposal->getId();
            }
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_REVOKE,
                message: new Message(body: json_encode(value: $message))
            );
        }

        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $this->buildPayload(proposalConnexion: $connection, viewer: $viewer);
    }

    private function isViewerAnalystOfProposals(array $proposals, User $viewer): bool
    {
        return \count(
            value: $this->proposalAnalystRepository->findBy(criteria: [
                'proposal' => $proposals,
                'analyst' => $viewer,
            ])
        ) > 0;
    }

    private function someProposalsGotProposalAnalysis(array $proposals, array $analyzers): bool
    {
        $params = ['proposal' => $proposals];
        if (!empty($analyzers)) {
            $params['updatedBy'] = $analyzers;
        }

        return \count(value: $this->proposalAnalysisRepository->findBy(criteria: $params)) > 0;
    }

    private function revokeAllAnalystsFromProposals(array $proposals, User $viewer): void
    {
        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            if ($viewer->isAdmin()) {
                $proposal->clearProposalAnalyses();
            }

            $proposal->clearProposalAnalysts();
        }

        $this->em->flush();
    }

    private function revokeAnalystsFromProposalsAndAnalysts(
        array $proposals,
        array $analysts,
        User $viewer
    ): void {
        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            foreach ($analysts as $analyst) {
                $proposal->removeAnalyst(analyst: $analyst);
                if ($viewer->isAdmin() && $proposal->getAnalyses()->count() > 0) {
                    /** @var ProposalAnalysis $proposalAnalysis */
                    foreach ($proposal->getAnalyses() as $proposalAnalysis) {
                        if ($analyst === $proposalAnalysis->getUpdatedBy()) {
                            $proposal->removeProposalAnalysis(proposalAnalysis: $proposalAnalysis);
                        }
                    }
                }
            }
        }

        $this->em->flush();
    }

    /**
     * @return array{proposals: ConnectionInterface, errorCode: null|string, viewer: User}
     */
    private function buildPayload(
        ConnectionInterface $proposalConnexion,
        User $viewer,
        ?string $errorMessage = null
    ): array {
        return [
            'proposals' => $proposalConnexion,
            'errorCode' => $errorMessage,
            'viewer' => $viewer,
        ];
    }
}
