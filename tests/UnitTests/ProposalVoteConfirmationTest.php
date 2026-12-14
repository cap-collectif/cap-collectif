<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\VoteType;
use Capco\AppBundle\Message\ProposalVoteConfirmationMessage;
use Capco\AppBundle\Service\ProposalVoteConfirmation;
use Capco\UserBundle\Entity\User;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks notification eligibility with real vote/recipient objects at the outbound message boundary.
 */
final class ProposalVoteConfirmationTest extends TestCase
{
    /** @dataProvider eligibility */
    public function testOnlyAnEligibleConfirmedVoteQueuesAnEmail(bool $selection, bool $account, string $condition, bool $expected): void
    {
        $step = $selection ? new SelectionStep() : new CollectStep();
        $step->setVoteType(VoteType::SIMPLE)->setSendVoteConfirmationEmail(true);
        $vote = $selection ? (new ProposalSelectionVote())->setSelectionStep($step) : (new ProposalCollectVote())->setCollectStep($step);
        $voter = $account ? (new User())->setEnabled(true)->setConfirmationToken(null) : new Participant();
        $voter->setEmail('voter@example.com');
        $account ? $vote->setUser($voter) : $vote->setParticipant($voter);
        $vote->setId(123)->setIsAccounted(true)->setCompletedStatus();

        switch ($condition) {
            case 'opt-out':
                $step->setSendVoteConfirmationEmail(false);

                break;

            case 'disabled':
                $step->setVoteType(VoteType::DISABLED);

                break;

            case 'budget':
                $step->setVoteType(VoteType::BUDGET)->setBudget(100);

                break;

            case 'ranking':
                $step->setVotesRanking(true)->setVotesLimit(3);

                break;

            case 'secret':
                $step->setSecretBallot(true);

                break;

            case 'threshold':
                $step->setVoteThreshold(5);

                break;

            case 'minimum':
                $step->setVotesMin(2);

                break;

            case 'maximum':
                $step->setVotesLimit(3);

                break;

            case 'no-email':
                $voter->setEmail(null);

                break;

            case 'unverified-email':
                $voter->setConfirmationToken('unverified');

                break;

            case 'incomplete':
                $vote->setMissingRequirementsStatus();

                break;

            case 'not-counted':
                $vote->setIsAccounted(false);

                break;
        }

        $bus = $this->createMock(MessageBusInterface::class);
        if ($expected) {
            $bus->expects($this->once())->method('dispatch')
                ->with($this->callback(static fn ($message): bool => $message instanceof ProposalVoteConfirmationMessage && 123 === $message->voteId))
                ->willReturn(new Envelope(new ProposalVoteConfirmationMessage(123)))
            ;
        } else {
            $bus->expects($this->never())->method('dispatch');
        }
        (new ProposalVoteConfirmation($bus, new NullLogger()))->schedule($vote);
    }

    /** @return iterable<string, array{bool, bool, string, bool}> */
    public static function eligibility(): iterable
    {
        foreach ([false, true] as $selection) {
            foreach ([false, true] as $account) {
                foreach (['eligible', 'opt-out', 'disabled', 'budget', 'ranking', 'secret', 'threshold', 'minimum', 'maximum', 'no-email', 'unverified-email', 'incomplete', 'not-counted'] as $condition) {
                    $expected = \in_array($condition, ['eligible', 'budget', 'secret', 'threshold'], true);

                    yield ($selection ? 'selection' : 'collect') . '-' . ($account ? 'account' : 'participant') . '-' . $condition => [$selection, $account, $condition, $expected];
                }
            }
        }
    }
}
