<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\AppBundle\Enum\ProposalAssignmentErrorCode;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalSupervisorRepository;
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

class AssignSupervisorToProposalsMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ConnectionBuilderInterface $builder,
        private readonly ProposalSupervisorRepository $proposalSupervisorRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly Publisher $publisher
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $proposalIds = $input->offsetGet(offset: 'proposalIds');
        $supervisorId = $input->offsetGet(offset: 'supervisorId');

        $supervisor = $supervisorId
            ? $this->globalIdResolver->resolve(uuidOrGlobalId: $supervisorId, userOrAnon: $viewer)
            : null;
        if (null !== $supervisorId && '' !== $supervisorId && null === $supervisor) {
            throw new UserError(message: 'Access denied to this field.');
        }

        $proposals = $this->globalIdResolver->resolveTypeByIds(uuidOrGlobalIds: $proposalIds, userOrAnon: $viewer, type: 'Proposal');
        if (null === $proposals) {
            throw new UserError(message: 'Access denied to this field.');
        }

        // unassigned supervisor to proposals
        if (!$supervisor && !empty($proposalIds)) {
            return $this->unassignedSupervisor(proposals: $proposals, input: $input);
        }

        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            $connection = $this->buildErrorConnection(proposal: $proposal, proposals: $proposals, input: $input);
            if (null === $connection) {
                continue;
            }

            return $this->buildPayload(
                proposalConnexion: $connection,
                errorMessage: ProposalAssignmentErrorCode::ACCESS_DENIED_TO_ASSIGN_SUPERVISOR
            );
        }

        $assignationChanges = self::getAssignationChanges(proposals: $proposals, newSupervisor: $supervisor);
        $payload = $this->assignSupervisorToProposals(proposals: $proposals, supervisor: $supervisor, viewer: $viewer, input: $input);
        $this->notify(assignationsChanges: $assignationChanges, supervisor: $supervisor);

        return $payload;
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function revokeSupervisorToProposals(array $proposals, Arg $input): array
    {
        $this->proposalSupervisorRepository->deleteByProposalIds(proposalIds: $proposals);

        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            $proposal->removeSupervisor();
        }
        $this->em->flush();
        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $this->buildPayload(proposalConnexion: $connection);
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function assignSupervisorToProposals(
        array $proposals,
        User $supervisor,
        User $viewer,
        Arg $input
    ): array {
        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            // change supervisor
            if ($proposal->getSupervisor() && $supervisor !== $proposal->getSupervisor()) {
                $proposal->changeSupervisor(supervisor: $supervisor, viewer: $viewer);
                $proposal->removeAssessment();

                continue;
            }
            // assign supervisor
            $proposalSupervisor = (new ProposalSupervisor(proposal: $proposal, supervisor: $supervisor))->setAssignedBy(
                assignedBy: $viewer
            );
            $proposal->setSupervisor(proposalSupervisor: $proposalSupervisor);
            $supervisor->addSupervisedProposal(proposalSupervisor: $proposalSupervisor);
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

    private function notify(array $assignationsChanges, User $supervisor): void
    {
        $message = [
            'assigned' => $supervisor->getId(),
            'role' => 'tag.filter.opinion',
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
                'assigned' => $revokation['supervisor']->getId(),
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
    private static function getAssignationChanges(array $proposals, User $newSupervisor): array
    {
        $newAssignations = [];
        $revokations = [];
        foreach ($proposals as $proposal) {
            $proposal = \is_array(value: $proposal) ? $proposal[0] : $proposal;
            $supervisor = $proposal->getSupervisor();
            if ($supervisor instanceof User && $supervisor === $newSupervisor) {
                continue;
            }
            $newAssignations[] = $proposal;
            if (!$supervisor instanceof User) {
                continue;
            }
            $revokations[$supervisor->getUsername()] ??= [
                'supervisor' => $supervisor,
                'unassignations' => [],
            ];
            $revokations[$supervisor->getUsername()]['unassignations'][] = $proposal;
        }

        return [
            'newAssignations' => $newAssignations,
            'revokations' => $revokations,
        ];
    }

    /**
     * @return array{proposals: null|ConnectionInterface, errorCode: null|string}
     */
    private function unassignedSupervisor(array $proposals, Arg $input): array
    {
        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            $connection = $this->buildErrorConnection(proposal: $proposal, proposals: $proposals, input: $input);
            if (!$connection) {
                continue;
            }

            return $this->buildPayload(
                proposalConnexion: $connection,
                errorMessage: ProposalAssignmentErrorCode::ACCESS_DENIED_TO_REVOKE_SUPERVISOR
            );
        }

        return $this->revokeSupervisorToProposals(proposals: $proposals, input: $input);
    }

    private function buildErrorConnection(
        $proposal,
        array $proposals,
        Arg $input
    ): ?ConnectionInterface {
        $proposal = \is_array(value: $proposal) ? $proposal[0] : $proposal;
        if ($this->isGranted(proposal: $proposal)) {
            return null;
        }

        $connection = $this->builder->connectionFromArray(array: $proposals, args: $input);
        $connection->setTotalCount(totalCount: \count(value: $proposals));

        return $connection;
    }

    private function isGranted($proposal): bool
    {
        return $this->authorizationChecker->isGranted(
            ProposalAnalysisRelatedVoter::ASSIGN_SUPERVISOR,
            $proposal
        );
    }
}
