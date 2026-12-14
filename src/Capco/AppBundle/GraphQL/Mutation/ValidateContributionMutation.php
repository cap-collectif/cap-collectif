<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\AbstractProposalVote;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Interfaces\Authorable;
use Capco\AppBundle\Entity\Interfaces\ContributionInterface;
use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProposalStepInterface;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Entity\VocalContribution;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Participant\ParticipantIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\ViewerIsMeetingRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Model\Publishable;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Capco\AppBundle\Service\ReplyCounterIndexer;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ValidateContributionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ParticipantIsMeetingRequirementsResolver $participantIsMeetingRequirementsResolver,
        private readonly ViewerIsMeetingRequirementsResolver $viewerIsMeetingRequirementsResolver,
        private readonly UrlResolver $stepUrlResolver,
        private readonly ParticipantHelper $participantHelper,
        private readonly ReplyCounterIndexer $replyCounterIndexer,
        private readonly ProposalVoteAccountHandler $proposalVoteAccountHandler,
        private readonly Indexer $indexer,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly ProposalCollectVoteRepository $proposalCollectVoteRepository,
        private readonly ProjectParticipantsTotalCountCacheHandler $projectParticipantsTotalCountCacheHandler,
        private readonly ParticipantRepository $paritcipantRepository,
        private readonly Publisher $publisher,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly Manager $toggleManager,
        private readonly ProposalVoteConfirmation $proposalVoteConfirmation,
    ) {}

    /**
     * @return array{'redirectUrl': string, 'proposal'?: Proposal, 'errorCode'?: null|string}
     */
    public function __invoke(Argument $input, ?User $viewer = null): array
    {
        $this->formatInput(input: $input);
        $token = $input->offsetGet(offset: 'token');

        if (!$viewer && !$token) {
            throw new UserError(message: 'You must be logged in or send a participant token');
        }

        try {
            $participant = $this->participantHelper->getParticipantByToken(token: $token);
        } catch (ParticipantNotFoundException) {
            $participant = null;
        }

        $contributor = $participant ?? $viewer;
        if (!$contributor) {
            throw new UserError(message: 'You must be logged in or send a valid participant token');
        }

        $contributionId = $input->offsetGet(offset: 'contributionId');
        if ('VocalContribution' === (GlobalId::fromGlobalId(globalId: $contributionId)['type'] ?? null)) {
            if (!$this->toggleManager->isActive(name: Manager::vocal_contribution)) {
                throw new UserError(message: 'Vocal contributions feature is disabled.');
            }

            $vocal = $this->getVocalContribution(contributionId: $contributionId, viewer: $viewer, participant: $participant);
            $this->validateVocalContribution(vocal: $vocal, viewer: $viewer, participant: $participant);
            $this->em->flush();

            return ['redirectUrl' => '/'];
        }

        $contribution = $this->getContribution(contributionId: $contributionId, viewer: $viewer, participant: $participant);
        $step = $this->getStep(contribution: $contribution);

        if (!$step->isOpen()) {
            throw new UserError(message: 'Step closed');
        }

        $redirectUrl = $this->getRedirectUrl(contribution: $contribution);

        $this->validateContribution(contributor: $contributor, contribution: $contribution);

        $this->em->flush();

        return [
            'redirectUrl' => $redirectUrl,
            'proposal' => $contribution instanceof Proposal ? $contribution : null,
        ];
    }

    private function getVocalContribution(string $contributionId, ?User $viewer, ?Participant $participant): VocalContribution
    {
        $context = null;
        if (!$viewer && $participant) {
            $context = new \ArrayObject(array: ['disable_acl' => true]);
        }

        $vocal = $this->globalIdResolver->resolve(uuidOrGlobalId: $contributionId, userOrAnon: $viewer ?? $participant, context: $context);
        if (!$vocal instanceof VocalContribution) {
            throw new UserError(message: sprintf('Vocal contribution with ID %s not found.', $contributionId));
        }

        return $vocal;
    }

    private function validateVocalContribution(VocalContribution $vocal, ?User $viewer, ?Participant $participant): void
    {
        $step = $this->collectStepRepository->findVocalContributionStep();
        if (!$step || !$step->isOpen()) {
            throw new UserError(message: 'Step closed');
        }

        if ($viewer) {
            if ($vocal->getUser() !== $viewer) {
                if (!$participant || $vocal->getParticipant() !== $participant) {
                    throw new UserError(message: 'Given viewer is not the author of the vocal contribution');
                }
                $vocal->setUser(user: $viewer);
            }
            $this->validateViewerRequirements(step: $step, viewer: $viewer);
        } elseif (!$participant || $vocal->getParticipant() !== $participant) {
            throw new UserError(message: 'Given participant is not the author of the vocal contribution');
        } else {
            $this->validateParticipantRequirements(participant: $participant, step: $step);
        }

        if (!$viewer && ContributionCompletionStatus::COMPLETED !== $vocal->getCompletionStatus()) {
            $participant?->recordValidatedParticipation();
        }
        $vocal->setCompletedStatus();
    }

    private function getContribution(string $contributionId, ?User $viewer = null, ?Participant $participant = null): ContributionInterface
    {
        $context = null;
        if (!$viewer && $participant) {
            $context = new \ArrayObject(array: ['disable_acl' => true]);
        }

        $contribution = $this->globalIdResolver->resolve(uuidOrGlobalId: $contributionId, userOrAnon: $viewer, context: $context);

        if (!$contribution instanceof ContributionInterface) {
            throw new UserError(message: sprintf('Contribution with ID %s not found.', $contributionId));
        }

        return $contribution;
    }

    private function getStep(ContributionInterface $contribution): AbstractStep
    {
        if ($contribution instanceof Reply) {
            return $contribution->getQuestionnaire()->getStep();
        }
        if ($contribution instanceof Proposal) {
            return $contribution->getStep();
        }
        if ($contribution instanceof ProposalSelectionVote) {
            return $contribution->getSelectionStep();
        }
        if ($contribution instanceof ProposalCollectVote) {
            return $contribution->getCollectStep();
        }

        throw new UserError(message: 'No Step found for this contribution');
    }

    private function validateContribution(ContributorInterface $contributor, ContributionInterface $contribution): void
    {
        $step = $this->getStep(contribution: $contribution);

        if ($contributor instanceof Participant) {
            $this->validateParticipant(contribution: $contribution, participant: $contributor, step: $step);
        }

        if ($contributor instanceof User) {
            $this->validateViewer(contribution: $contribution, viewer: $contributor, step: $step);
        }

        $wasCompleted = ContributionCompletionStatus::COMPLETED === $contribution->getCompletionStatus();
        $contribution->setCompletedStatus();
        if (
            $contributor instanceof Participant && !$wasCompleted
            && ($contribution instanceof Reply || $contribution instanceof Proposal)
            && !$contribution->isDraft()
        ) {
            $contributor->recordValidatedParticipation();
        }

        if (
            $contribution instanceof Publishable
            && !($contribution instanceof Proposal && $contribution->requiresPriorModeration())
        ) {
            $contribution->setPublishedAt(publishedAt: new \DateTime());
        }

        if ($contribution instanceof Reply) {
            $this->em->flush();
            $this->replyCounterIndexer->syncIndex(reply: $contribution);
        }

        if (
            $contribution instanceof Proposal
            && !$contribution->isAwaitingEmailConfirmationForPriorModeration()
        ) {
            $messageBody = json_encode(value: ['proposalId' => $contribution->getId()]);
            if (false === $messageBody) {
                throw new UserError(message: 'Could not encode proposalId.');
            }

            $this->em->flush();

            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
                message: new Message(body: $messageBody)
            );

            $this->indexer->index(entityFQN: Proposal::class, identifier: $contribution->getId());
            $this->indexer->finishBulk();
        }

        if ($contribution instanceof AbstractProposalVote) {
            if (!$step instanceof ProposalStepInterface) {
                throw new UserError(message: 'Invalid step for proposal votes');
            }
            if ($contributor instanceof Participant) {
                $project = $step->getProject();
                $hasAlreadyParticipatedInThisProject = $this->paritcipantRepository->findWithContributionsByProjectAndParticipant(project: $project, participant: $contributor);

                $wasAccounted = $contribution->getIsAccounted();
                $this->proposalVoteAccountHandler->checkIfParticipantVotesAreStillAccounted(
                    step: $step,
                    vote: $contribution,
                    participant: $contributor,
                    isAddingVote: true,
                    publishValidatedVotes: true
                );
                if ((!$wasCompleted || !$wasAccounted) && $contribution->getIsAccounted()) {
                    $contributor->recordValidatedParticipation();
                }
                $this->saveValidatedVote(vote: $contribution, wasCompleted: $wasCompleted);
                $this->indexer->index(entityFQN: AbstractVote::class, identifier: $contribution->getId());
                $this->indexer->index(entityFQN: Proposal::class, identifier: $contribution->getProposal()->getId());

                if ($step instanceof CollectStep || $step instanceof SelectionStep) {
                    $isVotesRanking = $step->isVotesRanking();
                } else {
                    $isVotesRanking = false;
                }

                if ($isVotesRanking) {
                    $votes = [];
                    if ($contribution instanceof ProposalSelectionVote) {
                        $votes = $this->proposalSelectionVoteRepository->findBy(criteria: ['selectionStep' => $step, 'participant' => $contributor]);
                    } elseif ($contribution instanceof ProposalCollectVote) {
                        $votes = $this->proposalCollectVoteRepository->findBy(criteria: ['collectStep' => $step, 'participant' => $contributor]);
                    }
                    foreach ($votes as $vote) {
                        $this->indexer->index(entityFQN: AbstractVote::class, identifier: $vote->getId());
                    }
                }

                $this->projectParticipantsTotalCountCacheHandler->incrementTotalCount(
                    project: $project,
                    conditionCallBack: fn ($cachedItem): bool => $cachedItem->isHit() && !$hasAlreadyParticipatedInThisProject,
                );

                $this->indexer->finishBulk();
            } elseif ($contributor instanceof User) {
                $this->proposalVoteAccountHandler->checkIfUserVotesAreStillAccounted(step: $step, vote: $contribution, user: $contributor, isAddingVote: true);
                $this->saveValidatedVote(vote: $contribution, wasCompleted: $wasCompleted);
                if (($step instanceof CollectStep || $step instanceof SelectionStep) && $step->isVotesRanking()) {
                    $this->proposalVoteAccountHandler->indexBallot(step: $step, contributor: $contributor);
                } else {
                    $this->indexer->index(entityFQN: AbstractVote::class, identifier: $contribution->getId());
                }
                $this->indexer->finishBulk();

                $this->indexer->index(entityFQN: User::class, identifier: $contributor->getId());

                if ($step instanceof CollectStep || $step instanceof SelectionStep) {
                    $isVotesRanking = $step->isVotesRanking();
                } else {
                    $isVotesRanking = false;
                }

                if ($isVotesRanking) {
                    $votes = [];
                    if ($contribution instanceof ProposalSelectionVote) {
                        $votes = $this->proposalSelectionVoteRepository->findBy(criteria: ['selectionStep' => $step, 'user' => $contributor]);
                    } elseif ($contribution instanceof ProposalCollectVote) {
                        $votes = $this->proposalCollectVoteRepository->findBy(criteria: ['collectStep' => $step, 'user' => $contributor]);
                    }
                    foreach ($votes as $vote) {
                        $this->indexer->index(entityFQN: AbstractVote::class, identifier: $vote->getId());
                    }
                }
                $this->indexer->finishBulk();
            }
        }
    }

    private function saveValidatedVote(AbstractProposalVote $vote, bool $wasCompleted): void
    {
        $this->em->flush();

        if (!$wasCompleted) {
            $this->proposalVoteConfirmation->schedule(vote: $vote);
        }
    }

    private function validateParticipant(ContributionInterface $contribution, Participant $participant, AbstractStep $step): void
    {
        if ($contribution->getParticipant() !== $participant) {
            throw new UserError(message: 'Given participant is not the author of the contribution');
        }

        $this->validateParticipantRequirements(participant: $participant, step: $step);
    }

    private function validateViewer(ContributionInterface $contribution, User $viewer, AbstractStep $step): void
    {
        if (!$contribution instanceof Authorable) {
            throw new UserError(message: 'Contribution does not have an author');
        }

        if ($contribution->getAuthor() !== $viewer) {
            throw new UserError(message: 'Given viewer is not the author of the contribution');
        }

        $this->validateViewerRequirements(step: $step, viewer: $viewer);
    }

    private function validateParticipantRequirements(?Participant $participant, AbstractStep $step): void
    {
        $isMeetingTheRequirements = $this->participantIsMeetingRequirementsResolver->__invoke(participant: $participant, args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId())]));
        if (!$isMeetingTheRequirements) {
            throw new UserError(message: 'Participant does not meet requirements');
        }
    }

    private function validateViewerRequirements(AbstractStep $step, User $viewer): void
    {
        $isMeetingTheRequirements = $this->viewerIsMeetingRequirementsResolver->__invoke(args: new Argument(rawArguments: ['stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId())]), viewer: $viewer);
        if (!$isMeetingTheRequirements) {
            throw new UserError(message: 'Viewer does not meet requirements');
        }
    }

    private function getRedirectUrl(ContributionInterface $contribution): string
    {
        $step = $this->getStep(contribution: $contribution);

        return $this->stepUrlResolver->getStepUrl(step: $step, absolute: true);
    }
}
