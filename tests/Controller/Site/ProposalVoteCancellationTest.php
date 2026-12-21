<?php

declare(strict_types=1);

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ActionButtonLabel;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Enum\VoteType;
use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\AppBundle\Resolver\UrlResolver;
use Capco\Tests\Mailer\EmailWebTestCase;
use Capco\UserBundle\Entity\User;
use Firebase\JWT\JWT;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemoryTransport;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP, email delivery at the transport boundary, and persisted vote state with transactional cleanup.
 */
final class ProposalVoteCancellationTest extends EmailWebTestCase
{
    private InMemoryTransport $transport;
    private bool $failIndexing = false;
    private bool $indexingFailed = false;
    private bool $failIndexRefresh = false;
    private bool $indexRefreshFailed = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $this->transport);
    }

    /** @dataProvider voterTypes */
    public function testEmailLinkRecognizesItsAuthorAndOnlyCancelsAnonymousVotes(bool $withAccount, bool $selection): void
    {
        [$proposal, $step] = $this->openStep(selection: $selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser(user: $voter, firewallContext: 'main');
        }
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $this->browser->restart();
        $this->request(method: 'GET', uri: '/proposal-vote/cancel?token=a.b.c');
        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertTrue($this->voteExists(voteId: $voteId));

        $this->request(method: 'GET', uri: $url);
        self::assertResponseIsSuccessful();
        self::assertTrue($this->voteExists(voteId: $voteId));
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));

        $form = $this->browser->getCrawler()->filter(selector: 'form')->form();
        $this->request(method: 'POST', uri: $form->getUri(), parameters: ['token' => $form->getValues()['token']]);
        self::assertResponseRedirects(expectedLocation: 'https://capco.test/');
        self::assertTrue($this->voteExists(voteId: $voteId));

        $this->submitLink(url: $url);
        $this->assertLinkOutcome(withAccount: $withAccount, step: $step);
        self::assertSame($withAccount, $this->voteExists(voteId: $voteId));

        if ($voter instanceof User) {
            $this->assertViewer(authenticated: true, accountId: $voter->getId());
        } else {
            self::assertSame(base64_encode(string: $voter->getToken()), $this->browser->getCookieJar()->get(name: 'CapcoParticipant')?->getValue());
        }

        if ($withAccount) {
            return;
        }

        $newVoteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $this->submitLink(url: $url);
        $this->assertToast(variant: 'info', status: 'already-cancelled');
        self::assertTrue($this->voteExists(voteId: $newVoteId));
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function voterTypes(): iterable
    {
        yield 'participant on a collect step' => [false, false];

        yield 'participant on a selection step' => [false, true];

        yield 'account on a collect step' => [true, false];

        yield 'account on a selection step' => [true, true];
    }

    /** @dataProvider voterTypes */
    public function testCancellationSurvivesAnUnavailableSearchIndex(bool $withAccount, bool $selection): void
    {
        [$proposal, $step] = $this->openStep(selection: $selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser(user: $voter, firewallContext: 'main');
        }
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $this->browser->restart();
        $this->failIndexRefresh = true;
        $this->submitLink(url: $url);

        self::assertSame(!$withAccount, $this->indexRefreshFailed);
        $this->assertLinkOutcome(withAccount: $withAccount, step: $step);
        self::assertSame($withAccount, $this->voteExists(voteId: $voteId));
        if ($voter instanceof User) {
            $this->assertViewer(authenticated: true, accountId: $voter->getId());
        } else {
            self::assertSame(base64_encode(string: $voter->getToken()), $this->browser->getCookieJar()->get(name: 'CapcoParticipant')?->getValue());
        }

        if (!$withAccount) {
            $this->submitLink(url: $url);
            $this->assertToast(variant: 'info', status: 'already-cancelled');
        }
    }

    public function testAnAccountLinkCanBeOpenedWhileTheShieldIsEnabled(): void
    {
        [$proposal, $step] = $this->openStep(selection: true);
        $voter = $this->account();
        $this->browser->loginUser(user: $voter, firewallContext: 'main');
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $this->browser->restart();
        $this->setFeatureFlags(overrides: ['shield_mode' => true]);
        $this->submitLink(url: $url);

        $this->assertLinkOutcome(withAccount: true, step: $step);
        self::assertTrue($this->voteExists(voteId: $voteId));
        $this->assertViewer(authenticated: true, accountId: $voter->getId());
    }

    /** @dataProvider voterTypes */
    public function testAnEmailLinkPreservesAnActiveAccountAndOnlyCancelsAnonymousVotes(bool $withAccount, bool $selection): void
    {
        [$proposal, $step] = $this->openStep(selection: $selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser(user: $voter, firewallContext: 'main');
        }
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $otherUser = $this->account();
        $this->browser->restart();
        $this->browser->loginUser(user: $otherUser, firewallContext: 'main');
        $this->submitLink(url: $url);

        $this->assertLinkOutcome(withAccount: $withAccount, step: $step);
        self::assertSame($withAccount, $this->voteExists(voteId: $voteId));
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));
        $this->assertViewer(authenticated: true, accountId: $otherUser->getId());
    }

    /** @dataProvider settingsSteps */
    public function testAnAdministratorCanSaveTheEmailSetting(bool $selection, string $stepType): void
    {
        [, $step] = $this->openStep(selection: $selection);
        $admin = $this->account();
        $admin->addRole(role: 'ROLE_ADMIN');
        $this->em->flush();
        $this->browser->loginUser(user: $admin, firewallContext: 'main');

        $input = [
            'stepId' => GlobalId::toGlobalId(type: $stepType, id: $step->getId()),
            'label' => $step->getLabel(),
            'isEnabled' => true,
            'bodyUsingJoditWysiwyg' => false,
            'requirements' => [],
            'allowAuthorsToAddNews' => false,
            'votesRanking' => false,
            'voteType' => 'SIMPLE',
            'proposalArchivedTime' => 0,
            'proposalArchivedUnitTime' => 'MONTHS',
        ] + ($step instanceof CollectStep ? [
            'proposalForm' => $step->getProposalForm()->getId(),
            'isCollectByEmailEnabled' => false,
            'preventProposalEdit' => false,
            'preventProposalDelete' => false,
        ] : ['allowingProgressSteps' => false]);

        $mutation = 'update' . $stepType;
        $stepField = lcfirst(string: $stepType);
        $query = 'mutation($input: Update' . $stepType . 'Input!) { ' . $mutation . '(input: $input) { ' . $stepField . ' { sendVoteConfirmationEmail } } }';
        $stepId = $step->getId();
        foreach ([false, true] as $enabled) {
            $data = $this->graphql(query: $query, variables: ['input' => $input + ['sendVoteConfirmationEmail' => $enabled]]);
            self::assertSame($enabled, $data[$mutation][$stepField]['sendVoteConfirmationEmail']);
            $this->em->clear();
            self::assertSame($enabled, $this->em->find(className: $step::class, id: $stepId)->getSendVoteConfirmationEmail());
        }
    }

    /** @return iterable<string, array{bool, string}> */
    public static function settingsSteps(): iterable
    {
        yield 'collect step' => [false, 'CollectStep'];

        yield 'selection step' => [true, 'SelectionStep'];
    }

    /** @dataProvider settingsSteps */
    public function testConfirmationIsSentOnlyAfterTheEmailLinkAndAllRequirementsAreValidated(bool $selection): void
    {
        [$proposal, $step] = $this->openStep(selection: $selection);
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::FIRSTNAME)->setPosition(position: 1));
        $participant = $this->participant();
        $participant->setEmail(email: null);
        $this->em->flush();
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $participant);
        self::assertCount(0, $this->transport->getSent());

        $this->browser->getCookieJar()->set(cookie: new Cookie(name: 'CapcoParticipant', value: base64_encode(string: $participant->getToken()), expires: null, path: '/', domain: 'capco.test', secure: true));
        $data = $this->graphql(query: 'mutation($input: SendParticipantEmailWorkflowInput!) { sendParticipantEmailWorkflow(input: $input) { errorCode redirectUrl } }', variables: ['input' => [
            'participantToken' => base64_encode(string: $participant->getToken()),
            'email' => $this->uniqueEmail(),
            'redirectUrl' => 'https://capco.test/',
            'emailType' => 'PARTICIPANT_CONFIRMATION_EMAIL',
        ]])['sendParticipantEmailWorkflow'];
        self::assertNull($data['errorCode']);
        self::assertNotEmpty($data['redirectUrl']);
        self::assertCount(0, $this->transport->getSent());
        $this->browser->restart();
        $this->request(method: 'GET', uri: $data['redirectUrl']);
        self::assertResponseRedirects(expectedLocation: 'https://capco.test/');
        self::assertSame(base64_encode(string: $participant->getToken()), $this->browser->getCookieJar()->get(name: 'CapcoParticipant')?->getValue());
        self::assertCount(0, $this->transport->getSent());

        $mutation = 'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }';
        $variables = ['input' => ['contributionId' => GlobalId::toGlobalId(type: 'AbstractVote', id: $voteId), 'token' => base64_encode(string: $participant->getToken())]];
        $response = $this->graphResponse(query: $mutation, variables: $variables);
        self::assertCount(1, $response['errors']);
        self::assertSame('Participant does not meet requirements', $response['errors'][0]['message']);
        self::assertSame(['validateContribution'], $response['errors'][0]['path']);
        self::assertNull($response['data']['validateContribution']);
        self::assertSame(
            ContributionCompletionStatus::MISSING_REQUIREMENTS,
            $this->em->getConnection()->fetchOne(query: 'SELECT completion_status FROM votes WHERE id = ?', params: [$voteId])
        );
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne(query: 'SELECT is_accounted FROM votes WHERE id = ?', params: [$voteId]));
        self::assertCount(0, $this->transport->getSent());
        $updated = $this->graphql(query: 'mutation($input: UpdateParticipantInput!) { updateParticipant(input: $input) { validationErrors participant { firstname } } }', variables: ['input' => ['token' => base64_encode(string: $participant->getToken()), 'firstname' => 'Camille']])['updateParticipant'];
        self::assertNull($updated['validationErrors']);
        self::assertSame('Camille', $updated['participant']['firstname']);
        self::assertNotEmpty($this->graphql(query: $mutation, variables: $variables)['validateContribution']['redirectUrl']);
        $this->deliverConfirmation(voter: $this->em->find(className: Participant::class, id: $participant->getId()));
        self::assertCount(1, $this->transport->getSent());
    }

    public function testAnAnonymousVoteWithoutAnEmailDoesNotQueueAConfirmation(): void
    {
        [$proposal, $step] = $this->openStep(selection: false);
        $participant = $this->participant();
        $participant->setEmail(email: null);
        $this->em->flush();
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $participant);
        self::assertTrue($this->voteExists(voteId: $voteId));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider indexingAvailability */
    public function testOnlyTheValidatedVoteQueuesAConfirmation(bool $indexingFails): void
    {
        [$proposal, $step] = $this->openStep(selection: false);
        $step->addRequirement(requirement: (new Requirement())->setType(type: Requirement::EMAIL_VERIFIED)->setPosition(position: 0));
        $participant = $this->participant();
        $participant->setConfirmationToken(confirmationToken: 'not-yet-verified');
        $this->em->flush();

        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $participant);
        self::assertCount(0, $this->transport->getSent());

        $participant->setConfirmationToken(confirmationToken: null);
        $this->em->flush();

        $variables = ['input' => [
            'contributionId' => GlobalId::toGlobalId(type: 'AbstractVote', id: $voteId),
            'token' => base64_encode(string: $participant->getToken()),
        ]];
        $mutation = 'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }';
        $this->failIndexing = $indexingFails;
        $response = $this->graphResponse(query: $mutation, variables: $variables);
        if ($indexingFails) {
            self::assertTrue($this->indexingFailed);
            self::assertCount(1, $response['errors']);
            self::assertSame('Internal server Error', $response['errors'][0]['message']);
            self::assertSame(['validateContribution'], $response['errors'][0]['path']);
        } else {
            self::assertNotEmpty($response['data']['validateContribution']['redirectUrl']);
        }
        self::assertSame(
            ContributionCompletionStatus::COMPLETED,
            $this->em->getConnection()->fetchOne(query: 'SELECT completion_status FROM votes WHERE id = ?', params: [$voteId])
        );
        self::assertCount(1, $this->transport->getSent());

        $this->failIndexing = false;
        self::assertNotEmpty($this->graphql(query: $mutation, variables: $variables)['validateContribution']['redirectUrl']);
        self::assertCount(1, $this->transport->getSent());
    }

    /** @return iterable<string, array{bool}> */
    public static function indexingAvailability(): iterable
    {
        yield 'index available' => [false];

        yield 'index unavailable after the vote is saved' => [true];
    }

    public function testAnOptedOutStepDoesNotQueueAnEmail(): void
    {
        [$proposal, $step] = $this->openStep(selection: false);
        $step->setSendVoteConfirmationEmail(sendVoteConfirmationEmail: false);
        $this->em->flush();
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $this->participant());

        self::assertTrue($this->voteExists(voteId: $voteId));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider unavailableAnonymousVotes */
    public function testAnUnavailableAnonymousVoteCannotBeCancelled(string $status): void
    {
        [$proposal, $step] = $this->openStep(selection: false);
        $voter = $this->participant();
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        if ('closed' === $status) {
            $step->setEndAt(endAt: new \DateTime(datetime: '-1 hour'));
        } else {
            $proposal->setTrashedStatus(status: Trashable::STATUS_VISIBLE);
        }
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink(url: $this->agedLink(url: $url, age: 25 * 3600));
        $this->assertToast(variant: 'warning', status: $status);
        self::assertTrue($this->voteExists(voteId: $voteId));
        $this->assertViewer(authenticated: false);
        self::assertNull($this->browser->getCookieJar()->get(name: 'CapcoParticipant'));
    }

    /** @return iterable<string, array{string}> */
    public static function unavailableAnonymousVotes(): iterable
    {
        yield 'closed step' => ['closed'];

        yield 'proposal in the trash' => ['trashed'];
    }

    /** @dataProvider accountLinkAges */
    public function testAccountLinkOnlyAuthenticatesForTwentyFourHours(int $age, bool $expired, bool $legacy = false): void
    {
        [$proposal, $step] = $this->openStep(selection: true);
        $voter = $this->account();
        $this->browser->loginUser(user: $voter, firewallContext: 'main');
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $this->browser->restart();
        $this->submitLink(url: $this->agedLink(url: $url, age: $age, legacy: $legacy));

        self::assertTrue($this->voteExists(voteId: $voteId));
        if ($expired) {
            $this->assertToast(variant: 'warning', status: 'expired');
            $this->assertViewer(authenticated: false);
        } else {
            $this->assertLinkOutcome(withAccount: true, step: $step);
            $this->assertViewer(authenticated: true, accountId: $voter->getId());
        }
    }

    /** @return iterable<string, array{0: int, 1: bool, 2?: bool}> */
    public static function accountLinkAges(): iterable
    {
        yield 'within twenty-four hours' => [23 * 3600, false];

        yield 'previously issued account link' => [23 * 3600, false, true];

        yield 'exactly twenty-four hours' => [24 * 3600, true];

        yield 'after twenty-four hours' => [25 * 3600, true];
    }

    public function testAccountLinkStillAuthenticatesAfterTheStepCloses(): void
    {
        [$proposal, $step] = $this->openStep(selection: true);
        $voter = $this->account();
        $this->browser->loginUser(user: $voter, firewallContext: 'main');
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);
        $step->setEndAt(endAt: new \DateTime(datetime: '-1 hour'));
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink(url: $url);

        $this->assertLinkOutcome(withAccount: true, step: $step);
        $this->assertViewer(authenticated: true, accountId: $voter->getId());
        self::assertTrue($this->voteExists(voteId: $voteId));
    }

    public function testAccountCanRemoveTheirVoteManuallyAndStillUseTheLoginLink(): void
    {
        [$proposal, $step] = $this->openStep(selection: true);
        $voter = $this->account();
        $this->browser->loginUser(user: $voter, firewallContext: 'main');
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);

        $this->browser->restart();
        $this->submitLink(url: $url);
        self::assertTrue($this->voteExists(voteId: $voteId));
        $this->assertViewer(authenticated: true, accountId: $voter->getId());
        $this->graphql(query: 'mutation($input: RemoveProposalVoteInput!) { removeProposalVote(input: $input) { previousVoteId } }', variables: ['input' => [
            'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId()),
        ]]);
        self::assertFalse($this->voteExists(voteId: $voteId));

        $this->browser->restart();
        $this->submitLink(url: $url);
        $this->assertLinkOutcome(withAccount: true, step: $step);
        $this->assertViewer(authenticated: true, accountId: $voter->getId());
        self::assertFalse($this->voteExists(voteId: $voteId));
    }

    /** @dataProvider invalidAccounts */
    public function testAccountLinkRejectsAnInvalidatedRecipient(string $reason): void
    {
        [$proposal, $step] = $this->openStep(selection: true);
        $voter = $this->account();
        $this->browser->loginUser(user: $voter, firewallContext: 'main');
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);
        if ('disabled' === $reason) {
            $voter->setEnabled(enabled: false);
        } else {
            $voter->setPassword(password: 'changed-password');
        }
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink(url: $url);

        $this->assertToast(variant: 'danger', status: 'invalid');
        $this->assertViewer(authenticated: false);
        self::assertTrue($this->voteExists(voteId: $voteId));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAccounts(): iterable
    {
        yield 'disabled account' => ['disabled'];

        yield 'changed credentials' => ['password'];
    }

    /** @dataProvider anonymousLinkSteps */
    public function testAnonymousLinkRemainsUsableAfterTwentyFourHoursWhileTheStepIsOpen(bool $selection, bool $withoutEndDate): void
    {
        [$proposal, $step] = $this->openStep(selection: $selection);
        $voter = $this->participant();
        $voteId = $this->vote(proposal: $proposal, step: $step, voter: $voter);
        $url = $this->deliverConfirmation(voter: $voter);
        if ($withoutEndDate) {
            $step->setEndAt(endAt: null);
            $this->em->flush();
        }

        $this->browser->restart();
        $this->submitLink(url: $this->agedLink(url: $url, age: 30 * 86400));

        $this->assertToast(variant: 'success', status: 'cancelled');
        self::assertFalse($this->voteExists(voteId: $voteId));
        self::assertSame(base64_encode(string: $voter->getToken()), $this->browser->getCookieJar()->get(name: 'CapcoParticipant')?->getValue());
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function anonymousLinkSteps(): iterable
    {
        yield 'collect with end date' => [false, false];

        yield 'collect without end date' => [false, true];

        yield 'selection with end date' => [true, false];

        yield 'selection without end date' => [true, true];
    }

    protected function createIndexer(): Indexer
    {
        $indexer = parent::createIndexer();
        $indexer->method('index')->willReturnCallback(function (): void {
            if ($this->failIndexing) {
                $this->indexingFailed = true;

                throw new \RuntimeException(message: 'Search index unavailable');
            }
        });
        $indexer->method('finishBulk')->willReturnCallback(function (): void {
            if ($this->failIndexRefresh) {
                $this->indexRefreshFailed = true;

                throw new \RuntimeException(message: 'Search index unavailable');
            }
        });

        return $indexer;
    }

    /** @return array{Proposal, CollectStep|SelectionStep} */
    private function openStep(bool $selection): array
    {
        $proposal = $this->em->find(className: Proposal::class, id: 'proposal2');
        $step = $selection ? $this->em->find(className: SelectionStep::class, id: 'selectionstep1') : $proposal->getStep();
        $step->setIsEnabled(isEnabled: true);
        $step->setStartAt(startAt: new \DateTime(datetime: '-1 day'));
        $step->setEndAt(endAt: new \DateTime(datetime: 'first day of next month'));
        $step->setVoteType(voteType: VoteType::SIMPLE);
        $step->setVotesMin(votesMin: null);
        $step->setVotesLimit(limit: null);
        $step->setVotesRanking(value: false);
        $step->setBudget(budget: null);
        $step->setVoteThreshold(voteThreshold: null);
        $step->setSecretBallot(secretBallot: false);
        $step->setActionButtonLabel(actionButtonLabel: ActionButtonLabel::SIGN);
        $step->setSendVoteConfirmationEmail(sendVoteConfirmationEmail: true);
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $this->em->flush();

        return [$proposal, $step];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())
            ->setEmail(email: $this->uniqueEmail())
            ->setUsername(username: 'Voter')
            ->setToken(token: bin2hex(string: random_bytes(length: 32)))
        ;
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    private function vote(Proposal $proposal, CollectStep|SelectionStep $step, Participant|User $voter): string
    {
        $input = [
            'proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()),
            'stepId' => GlobalId::toGlobalId(type: 'AbstractStep', id: $step->getId()),
        ];
        if ($voter instanceof Participant) {
            $input['token'] = base64_encode(string: $voter->getToken());
            $mutation = 'addProposalSmsVote';
        } else {
            $mutation = 'addProposalVote';
        }
        $type = ucfirst(string: $mutation) . 'Input!';
        $data = $this->graphql(query: 'mutation($input: ' . $type . ') { ' . $mutation . '(input: $input) { vote { id } } }', variables: ['input' => $input]);

        $voteId = $data[$mutation]['vote']['id'] ?? null;
        self::assertNotNull($voteId, json_encode(value: $data, flags: \JSON_THROW_ON_ERROR));

        return (string) $voteId;
    }

    private function deliverConfirmation(Participant|User $voter): string
    {
        $voter->setLocale(locale: 'fr-FR');
        $this->em->flush();
        $messages = $this->transport->getSent();
        self::assertCount(1, $messages);
        self::getContainer()->get(id: MessageBusInterface::class)->dispatch($messages[0]->with(new ReceivedStamp(transportName: 'async')));
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertSame($voter->getEmail(), $email->getTo()[0]->getAddress());
        self::assertStringStartsWith('front.proposal-vote.confirmation-subject ', $email->getSubject());
        $html = new Crawler(node: (string) $email->getHtmlBody());
        self::assertSame('front.proposal-vote.confirmation-title', $html->filter(selector: 'h1')->text());
        self::assertStringContainsString('front.proposal-vote.confirmation-cancel-until-date', $html->text());
        self::assertStringContainsString('"endDate":"1er ', $html->text());
        $links = $html->filter(selector: 'a[href*="/proposal-vote/cancel?"]');
        self::assertCount(1, $links);
        self::assertSame($voter instanceof User ? 'global.login_me' : 'front.proposal-vote.confirmation-cancel {"voteType":"sign"}', $links->text());

        return $links->attr(attribute: 'href');
    }

    private function submitLink(string $url): void
    {
        $this->request(method: 'GET', uri: $url);
        self::assertResponseIsSuccessful();
        $form = $this->browser->getCrawler()->filter(selector: 'form')->form();
        $this->request(method: 'POST', uri: $form->getUri(), parameters: $form->getValues());
        self::assertResponseStatusCodeSame(expectedCode: 303);
    }

    private function assertLinkOutcome(bool $withAccount, CollectStep|SelectionStep $step): void
    {
        if ($withAccount) {
            self::assertResponseStatusCodeSame(expectedCode: 303);
            $location = $this->browser->getResponse()->headers->get(key: 'Location');
            $stepUrl = self::getContainer()->get(id: UrlResolver::class)->getStepUrl($step);
            $stepPath = parse_url(url: (string) $stepUrl, component: \PHP_URL_PATH);
            $redirectPath = parse_url(url: (string) $location, component: \PHP_URL_PATH);
            self::assertIsString($stepPath);
            self::assertIsString($redirectPath);
            self::assertStringEndsWith($stepPath, $redirectPath);
            self::assertNull(parse_url(url: (string) $location, component: \PHP_URL_QUERY));
        } else {
            $this->assertToast(variant: 'success', status: 'cancelled');
        }
    }

    private function assertToast(string $variant, string $status): void
    {
        $location = $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertStringContainsString('/project/', $location);
        $queryString = parse_url(url: (string) $location, component: \PHP_URL_QUERY);
        self::assertIsString($queryString);
        parse_str(string: $queryString, result: $query);
        $toastParam = $query['toast'] ?? null;
        self::assertIsString($toastParam);
        $toast = json_decode(json: $toastParam, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertSame($variant, $toast['variant']);
        self::assertSame('front.proposal-vote.cancellation-' . $status, $toast['message']);
        self::assertSame('sign', $toast['values']['voteType']);
    }

    private function voteExists(string $voteId): bool
    {
        return false !== $this->em->getConnection()->fetchOne(query: 'SELECT id FROM votes WHERE id = ?', params: [$voteId]);
    }

    private function agedLink(string $url, int $age, bool $legacy = false): string
    {
        $queryString = parse_url(url: $url, component: \PHP_URL_QUERY);
        self::assertIsString($queryString);
        parse_str(string: $queryString, result: $query);
        $token = $query['token'] ?? null;
        self::assertIsString($token);
        $claims = json_decode(json: JWT::urlsafeB64Decode(input: explode(separator: '.', string: $token)[1]), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        $claims['issuedAt'] -= $age;
        if ($legacy) {
            unset($claims['userId']);
        }
        $privateKey = self::getContainer()->get(id: ConfigFileSystem::class)->get('jwt/private.pem')->getContent();

        return strtok(string: $url, token: '?') . '?token=' . JWT::encode(payload: $claims, key: $privateKey, alg: 'RS256');
    }
}
