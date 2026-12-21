<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecisionMaker;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalDecisionMakerRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AssignDecisionMakerToProposalsMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ConnectionBuilderInterface $builder,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProposalDecisionMakerRepository $proposalDecisionMakerRepository,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $proposalIds = $input->offsetGet(offset: 'proposalIds');
        $decisionMakerId = $input->offsetGet(offset: 'decisionMakerId');

        $decisionMaker = $decisionMakerId
            ? $this->globalIdResolver->resolve(uuidOrGlobalId: $decisionMakerId, userOrAnon: $viewer)
            : null;
        if (null !== $decisionMakerId && '' !== $decisionMakerId && null === $decisionMaker) {
            throw new UserError(message: 'Access denied to this field.');
        }
        $proposals = $this->globalIdResolver->resolveTypeByIds(uuidOrGlobalIds: $proposalIds, userOrAnon: $viewer, type: 'Proposal');
        if (null === $proposals) {
            throw new UserError(message: 'Access denied to this field.');
        }

        // revoke decisionMaker to proposals
        if (!$decisionMaker && !empty($proposalIds)) {
            return $this->revokeDecisionMakerToProposals(proposals: $proposals, input: $input);
        }

        $assignationChanges = self::getAssignationChanges(proposals: $proposals, newDecisionMaker: $decisionMaker);
        $payload = $this->assignDecisionMakerToProposals(proposals: $proposals, decisionMaker: $decisionMaker, input: $input);
        $this->notify(assignationsChanges: $assignationChanges, decisionMaker: $decisionMaker);

        return $payload;
    }

    public function isGranted(array $proposalIds, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        foreach ($proposalIds as $proposalId) {
            /** * @var Proposal $proposal  */
            $proposal = $this->globalIdResolver->resolve(uuidOrGlobalId: $proposalId, userOrAnon: $viewer);
            if (!$proposal) {
                return false;
            }
            $isGranted = $this->authorizationChecker->isGranted(ProposalAnalysisRelatedVoter::ASSIGN_DECISION_MAKER, $proposal);
            if (!$isGranted) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function revokeDecisionMakerToProposals(array $proposals, Arg $input): array
    {
        $this->proposalDecisionMakerRepository->deleteByProposals(proposals: $proposals);

        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            $proposal->removeDecisionMaker();
        }
        $this->em->flush();
        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $this->buildPayload(proposalConnexion: $connection);
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function assignDecisionMakerToProposals(
        array $proposals,
        User $decisionMaker,
        Arg $input
    ): array {
        foreach ($proposals as $proposal) {
            /** @var Proposal $proposal */
            // change decision maker
            if ($proposal->getDecisionMaker() && $proposal->getDecisionMaker() !== $decisionMaker) {
                $proposal->changeDecisionMaker(decisionMaker: $decisionMaker);
                $proposal->removeDecision();

                continue;
            }
            // assign decision maker
            $proposalDecisionMaker = new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $decisionMaker);
            $proposal->setProposalDecisionMaker(proposalDecisionMaker: $proposalDecisionMaker);
        }
        $this->em->flush();
        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $this->buildPayload(proposalConnexion: $connection);
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function buildPayload(
        ?ConnectionInterface $proposalConnexion = null,
        ?string $errorMessage = null
    ): array {
        return [
            'proposals' => $proposalConnexion,
            'errorCode' => $errorMessage,
        ];
    }

    private function notify(array $assignationsChanges, User $decisionMaker): void
    {
        $message = [
            'assigned' => $decisionMaker->getId(),
            'role' => 'tag.filter.decision',
            'proposals' => [],
        ];
        foreach ($assignationsChanges['newAssignations'] as $proposal) {
            $message['proposals'][] = $proposal->getId();
        }
        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ASSIGNATION,
            message: new Message(body: json_encode(value: $message))
        );

        foreach ($assignationsChanges['revokations'] as $revokation) {
            $message = [
                'assigned' => $revokation['decisionMaker']->getId(),
                'proposals' => [],
            ];
            foreach ($revokation['unassignations'] as $proposal) {
                $message['proposals'][] = $proposal->getId();
            }
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_REVOKE,
                message: new Message(body: json_encode(value: $message))
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function getAssignationChanges(array $proposals, User $newDecisionMaker): array
    {
        $newAssignations = [];
        $revokations = [];
        foreach ($proposals as $proposal) {
            $proposal = \is_array(value: $proposal) ? $proposal[0] : $proposal;
            $decisionMaker = $proposal->getDecisionMaker();
            if ($decisionMaker instanceof User && $decisionMaker === $newDecisionMaker) {
                continue;
            }
            $newAssignations[] = $proposal;
            if (!$decisionMaker instanceof User) {
                continue;
            }
            $revokations[$decisionMaker->getUsername()] ??= [
                'decisionMaker' => $decisionMaker,
                'unassignations' => [],
            ];
            $revokations[$decisionMaker->getUsername()]['unassignations'][] = $proposal;
        }

        return [
            'newAssignations' => $newAssignations,
            'revokations' => $revokations,
        ];
    }
}
