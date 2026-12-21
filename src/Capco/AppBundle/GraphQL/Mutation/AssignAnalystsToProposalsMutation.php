<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalAssignmentErrorCode;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Repository\ProposalAnalysisRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AssignAnalystsToProposalsMutation implements MutationInterface
{
    use MutationTrait;
    use ResolverTrait;

    private const NB_MAX_ANALYSTS_ASSIGNED = 10;

    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EntityManagerInterface $em,
        private readonly ConnectionBuilderInterface $builder,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProposalAnalysisRepository $proposalAnalysisRepository,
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

        foreach ($proposals as $proposal) {
            if ($this->isGranted(proposal: $proposal)) {
                continue;
            }

            return $this->buildPayload(
                proposalConnexion: $connection,
                errorMessage: ProposalAssignmentErrorCode::ACCESS_DENIED_TO_ASSIGN_ANALYST
            );
        }
        $nbAnalysts = \count(value: $analystIds);
        if ($nbAnalysts > self::NB_MAX_ANALYSTS_ASSIGNED) {
            return $this->buildPayload(
                proposalConnexion: $connection,
                errorMessage: ProposalAssignmentErrorCode::MAX_ANALYSTS_REACHED
            );
        }

        $analysts = $analystIds
            ? $this->globalIdResolver->resolveTypeByIds(uuidOrGlobalIds: $analystIds, userOrAnon: $viewer, type: 'User')
            : null;
        if (null === $analysts) {
            throw new UserError(message: 'Access denied to this field.');
        }

        $newAssignations = self::getNewAssignations(proposals: $proposals, analysts: $analysts);

        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            if ($nbAnalysts + $proposal->getAnalysts()->count() <= self::NB_MAX_ANALYSTS_ASSIGNED) {
                $proposal->addAnalysts(analysts: $analysts);

                continue;
            }

            return $this->buildPayload(
                proposalConnexion: $connection,
                errorMessage: ProposalAssignmentErrorCode::MAX_ANALYSTS_REACHED
            );
        }
        $this->em->flush();

        $this->notifyNewAnalysts(newAssignations: $newAssignations);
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

    private static function getNewAssignations(array $proposals, array $analysts): ArrayCollection
    {
        $newAssignations = new ArrayCollection();
        foreach ($analysts as $analyst) {
            $proposals = self::getNewAssignationsForAnalyst(proposals: $proposals, analyst: $analyst);
            if (!empty($proposals)) {
                $assignation = (object) [
                    'analyst' => $analyst,
                    'proposals' => $proposals,
                ];
                $newAssignations->add(element: $assignation);
            }
        }

        return $newAssignations;
    }

    /**
     * @return list<Proposal>
     */
    private static function getNewAssignationsForAnalyst(array $proposals, User $analyst): array
    {
        $newAssignations = [];

        /** @var Proposal $proposal */
        foreach ($proposals as $proposal) {
            if (!$proposal->getAnalysts()->contains(element: $analyst)) {
                $newAssignations[] = $proposal;
            }
        }

        return $newAssignations;
    }

    private function notifyNewAnalysts(ArrayCollection $newAssignations): void
    {
        foreach ($newAssignations as $newAnalyst) {
            $message = [
                'assigned' => $newAnalyst->analyst->getId(),
                'role' => 'admin.global.evaluers',
                'proposals' => [],
            ];
            foreach ($newAnalyst->proposals as $proposal) {
                $message['proposals'][] = $proposal->getId();
            }
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ASSIGNATION,
                message: new Message(body: json_encode(value: $message))
            );
        }
    }

    private function isGranted($proposal): bool
    {
        return $this->authorizationChecker->isGranted(
            ProposalAnalysisRelatedVoter::ASSIGN_ANALYST,
            $proposal
        );
    }
}
