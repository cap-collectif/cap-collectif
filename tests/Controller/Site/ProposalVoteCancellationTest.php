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
        self::getContainer()->set('test.messenger.transport.async', $this->transport);
    }

    /** @dataProvider voterTypes */
    public function testEmailLinkRecognizesItsAuthorAndOnlyCancelsAnonymousVotes(bool $withAccount, bool $selection): void
    {
        [$proposal, $step] = $this->openStep($selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser($voter, 'main');
        }
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $this->browser->restart();
        $this->request('GET', '/proposal-vote/cancel?token=a.b.c');
        self::assertResponseStatusCodeSame(404);
        self::assertTrue($this->voteExists($voteId));

        $this->request('GET', $url);
        self::assertResponseIsSuccessful();
        self::assertTrue($this->voteExists($voteId));
        self::assertNull($this->browser->getCookieJar()->get('CapcoParticipant'));

        $form = $this->browser->getCrawler()->filter('form')->form();
        $this->request('POST', $form->getUri(), ['token' => $form->getValues()['token']]);
        self::assertResponseRedirects('https://capco.test/');
        self::assertTrue($this->voteExists($voteId));

        $this->submitLink($url);
        $this->assertLinkOutcome($withAccount, $step);
        self::assertSame($withAccount, $this->voteExists($voteId));

        if ($voter instanceof User) {
            $this->assertViewer(true, $voter->getId());
        } else {
            self::assertSame(base64_encode($voter->getToken()), $this->browser->getCookieJar()->get('CapcoParticipant')?->getValue());
        }

        if ($withAccount) {
            return;
        }

        $newVoteId = $this->vote($proposal, $step, $voter);
        $this->submitLink($url);
        $this->assertToast('info', 'already-cancelled');
        self::assertTrue($this->voteExists($newVoteId));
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
        [$proposal, $step] = $this->openStep($selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser($voter, 'main');
        }
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $this->browser->restart();
        $this->failIndexRefresh = true;
        $this->submitLink($url);

        self::assertSame(!$withAccount, $this->indexRefreshFailed);
        $this->assertLinkOutcome($withAccount, $step);
        self::assertSame($withAccount, $this->voteExists($voteId));
        if ($voter instanceof User) {
            $this->assertViewer(true, $voter->getId());
        } else {
            self::assertSame(base64_encode($voter->getToken()), $this->browser->getCookieJar()->get('CapcoParticipant')?->getValue());
        }

        if (!$withAccount) {
            $this->submitLink($url);
            $this->assertToast('info', 'already-cancelled');
        }
    }

    public function testAnAccountLinkCanBeOpenedWhileTheShieldIsEnabled(): void
    {
        [$proposal, $step] = $this->openStep(true);
        $voter = $this->account();
        $this->browser->loginUser($voter, 'main');
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $this->browser->restart();
        $this->setFeatureFlags(['shield_mode' => true]);
        $this->submitLink($url);

        $this->assertLinkOutcome(true, $step);
        self::assertTrue($this->voteExists($voteId));
        $this->assertViewer(true, $voter->getId());
    }

    /** @dataProvider voterTypes */
    public function testAnEmailLinkPreservesAnActiveAccountAndOnlyCancelsAnonymousVotes(bool $withAccount, bool $selection): void
    {
        [$proposal, $step] = $this->openStep($selection);
        $voter = $withAccount ? $this->account() : $this->participant();
        if ($voter instanceof User) {
            $this->browser->loginUser($voter, 'main');
        }
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $otherUser = $this->account();
        $this->browser->restart();
        $this->browser->loginUser($otherUser, 'main');
        $this->submitLink($url);

        $this->assertLinkOutcome($withAccount, $step);
        self::assertSame($withAccount, $this->voteExists($voteId));
        self::assertNull($this->browser->getCookieJar()->get('CapcoParticipant'));
        $this->assertViewer(true, $otherUser->getId());
    }

    /** @dataProvider settingsSteps */
    public function testAnAdministratorCanSaveTheEmailSetting(bool $selection, string $stepType): void
    {
        [, $step] = $this->openStep($selection);
        $admin = $this->account();
        $admin->addRole('ROLE_ADMIN');
        $this->em->flush();
        $this->browser->loginUser($admin, 'main');

        $input = [
            'stepId' => GlobalId::toGlobalId($stepType, $step->getId()),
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
        $stepField = lcfirst($stepType);
        $query = 'mutation($input: Update' . $stepType . 'Input!) { ' . $mutation . '(input: $input) { ' . $stepField . ' { sendVoteConfirmationEmail } } }';
        $stepId = $step->getId();
        foreach ([false, true] as $enabled) {
            $data = $this->graphql($query, ['input' => $input + ['sendVoteConfirmationEmail' => $enabled]]);
            self::assertSame($enabled, $data[$mutation][$stepField]['sendVoteConfirmationEmail']);
            $this->em->clear();
            self::assertSame($enabled, $this->em->find($step::class, $stepId)->getSendVoteConfirmationEmail());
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
        [$proposal, $step] = $this->openStep($selection);
        $step->addRequirement((new Requirement())->setType(Requirement::EMAIL_VERIFIED)->setPosition(0));
        $step->addRequirement((new Requirement())->setType(Requirement::FIRSTNAME)->setPosition(1));
        $participant = $this->participant();
        $participant->setEmail(null);
        $this->em->flush();
        $voteId = $this->vote($proposal, $step, $participant);
        self::assertCount(0, $this->transport->getSent());

        $this->browser->getCookieJar()->set(new Cookie('CapcoParticipant', base64_encode($participant->getToken()), null, '/', 'capco.test', true));
        $data = $this->graphql('mutation($input: SendParticipantEmailWorkflowInput!) { sendParticipantEmailWorkflow(input: $input) { errorCode redirectUrl } }', ['input' => [
            'participantToken' => base64_encode($participant->getToken()),
            'email' => $this->uniqueEmail(),
            'redirectUrl' => 'https://capco.test/',
            'emailType' => 'PARTICIPANT_CONFIRMATION_EMAIL',
        ]])['sendParticipantEmailWorkflow'];
        self::assertNull($data['errorCode']);
        self::assertNotEmpty($data['redirectUrl']);
        self::assertCount(0, $this->transport->getSent());
        $this->browser->restart();
        $this->request('GET', $data['redirectUrl']);
        self::assertResponseRedirects('https://capco.test/');
        self::assertSame(base64_encode($participant->getToken()), $this->browser->getCookieJar()->get('CapcoParticipant')?->getValue());
        self::assertCount(0, $this->transport->getSent());

        $mutation = 'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }';
        $variables = ['input' => ['contributionId' => GlobalId::toGlobalId('AbstractVote', $voteId), 'token' => base64_encode($participant->getToken())]];
        $response = $this->graphResponse($mutation, $variables);
        self::assertCount(1, $response['errors']);
        self::assertSame('Participant does not meet requirements', $response['errors'][0]['message']);
        self::assertSame(['validateContribution'], $response['errors'][0]['path']);
        self::assertNull($response['data']['validateContribution']);
        self::assertSame(
            ContributionCompletionStatus::MISSING_REQUIREMENTS,
            $this->em->getConnection()->fetchOne('SELECT completion_status FROM votes WHERE id = ?', [$voteId])
        );
        self::assertSame(0, (int) $this->em->getConnection()->fetchOne('SELECT is_accounted FROM votes WHERE id = ?', [$voteId]));
        self::assertCount(0, $this->transport->getSent());
        $updated = $this->graphql('mutation($input: UpdateParticipantInput!) { updateParticipant(input: $input) { validationErrors participant { firstname } } }', ['input' => ['token' => base64_encode($participant->getToken()), 'firstname' => 'Camille']])['updateParticipant'];
        self::assertNull($updated['validationErrors']);
        self::assertSame('Camille', $updated['participant']['firstname']);
        self::assertNotEmpty($this->graphql($mutation, $variables)['validateContribution']['redirectUrl']);
        $this->deliverConfirmation($this->em->find(Participant::class, $participant->getId()));
        self::assertCount(1, $this->transport->getSent());
    }

    public function testAnAnonymousVoteWithoutAnEmailDoesNotQueueAConfirmation(): void
    {
        [$proposal, $step] = $this->openStep(false);
        $participant = $this->participant();
        $participant->setEmail(null);
        $this->em->flush();
        $voteId = $this->vote($proposal, $step, $participant);
        self::assertTrue($this->voteExists($voteId));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider indexingAvailability */
    public function testOnlyTheValidatedVoteQueuesAConfirmation(bool $indexingFails): void
    {
        [$proposal, $step] = $this->openStep(false);
        $step->addRequirement((new Requirement())->setType(Requirement::EMAIL_VERIFIED)->setPosition(0));
        $participant = $this->participant();
        $participant->setConfirmationToken('not-yet-verified');
        $this->em->flush();

        $voteId = $this->vote($proposal, $step, $participant);
        self::assertCount(0, $this->transport->getSent());

        $participant->setConfirmationToken(null);
        $this->em->flush();

        $variables = ['input' => [
            'contributionId' => GlobalId::toGlobalId('AbstractVote', $voteId),
            'token' => base64_encode($participant->getToken()),
        ]];
        $mutation = 'mutation($input: ValidateContributionInput!) { validateContribution(input: $input) { redirectUrl } }';
        $this->failIndexing = $indexingFails;
        $response = $this->graphResponse($mutation, $variables);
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
            $this->em->getConnection()->fetchOne('SELECT completion_status FROM votes WHERE id = ?', [$voteId])
        );
        self::assertCount(1, $this->transport->getSent());

        $this->failIndexing = false;
        self::assertNotEmpty($this->graphql($mutation, $variables)['validateContribution']['redirectUrl']);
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
        [$proposal, $step] = $this->openStep(false);
        $step->setSendVoteConfirmationEmail(false);
        $this->em->flush();
        $voteId = $this->vote($proposal, $step, $this->participant());

        self::assertTrue($this->voteExists($voteId));
        self::assertCount(0, $this->transport->getSent());
    }

    /** @dataProvider unavailableAnonymousVotes */
    public function testAnUnavailableAnonymousVoteCannotBeCancelled(string $status): void
    {
        [$proposal, $step] = $this->openStep(false);
        $voter = $this->participant();
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        if ('closed' === $status) {
            $step->setEndAt(new \DateTime('-1 hour'));
        } else {
            $proposal->setTrashedStatus(Trashable::STATUS_VISIBLE);
        }
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink($this->agedLink($url, 25 * 3600));
        $this->assertToast('warning', $status);
        self::assertTrue($this->voteExists($voteId));
        $this->assertViewer(false);
        self::assertNull($this->browser->getCookieJar()->get('CapcoParticipant'));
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
        [$proposal, $step] = $this->openStep(true);
        $voter = $this->account();
        $this->browser->loginUser($voter, 'main');
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $this->browser->restart();
        $this->submitLink($this->agedLink($url, $age, $legacy));

        self::assertTrue($this->voteExists($voteId));
        if ($expired) {
            $this->assertToast('warning', 'expired');
            $this->assertViewer(false);
        } else {
            $this->assertLinkOutcome(true, $step);
            $this->assertViewer(true, $voter->getId());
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
        [$proposal, $step] = $this->openStep(true);
        $voter = $this->account();
        $this->browser->loginUser($voter, 'main');
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);
        $step->setEndAt(new \DateTime('-1 hour'));
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink($url);

        $this->assertLinkOutcome(true, $step);
        $this->assertViewer(true, $voter->getId());
        self::assertTrue($this->voteExists($voteId));
    }

    public function testAccountCanRemoveTheirVoteManuallyAndStillUseTheLoginLink(): void
    {
        [$proposal, $step] = $this->openStep(true);
        $voter = $this->account();
        $this->browser->loginUser($voter, 'main');
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);

        $this->browser->restart();
        $this->submitLink($url);
        self::assertTrue($this->voteExists($voteId));
        $this->assertViewer(true, $voter->getId());
        $this->graphql('mutation($input: RemoveProposalVoteInput!) { removeProposalVote(input: $input) { previousVoteId } }', ['input' => [
            'proposalId' => GlobalId::toGlobalId('Proposal', $proposal->getId()),
            'stepId' => GlobalId::toGlobalId('AbstractStep', $step->getId()),
        ]]);
        self::assertFalse($this->voteExists($voteId));

        $this->browser->restart();
        $this->submitLink($url);
        $this->assertLinkOutcome(true, $step);
        $this->assertViewer(true, $voter->getId());
        self::assertFalse($this->voteExists($voteId));
    }

    /** @dataProvider invalidAccounts */
    public function testAccountLinkRejectsAnInvalidatedRecipient(string $reason): void
    {
        [$proposal, $step] = $this->openStep(true);
        $voter = $this->account();
        $this->browser->loginUser($voter, 'main');
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);
        if ('disabled' === $reason) {
            $voter->setEnabled(false);
        } else {
            $voter->setPassword('changed-password');
        }
        $this->em->flush();

        $this->browser->restart();
        $this->submitLink($url);

        $this->assertToast('danger', 'invalid');
        $this->assertViewer(false);
        self::assertTrue($this->voteExists($voteId));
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
        [$proposal, $step] = $this->openStep($selection);
        $voter = $this->participant();
        $voteId = $this->vote($proposal, $step, $voter);
        $url = $this->deliverConfirmation($voter);
        if ($withoutEndDate) {
            $step->setEndAt(null);
            $this->em->flush();
        }

        $this->browser->restart();
        $this->submitLink($this->agedLink($url, 30 * 86400));

        $this->assertToast('success', 'cancelled');
        self::assertFalse($this->voteExists($voteId));
        self::assertSame(base64_encode($voter->getToken()), $this->browser->getCookieJar()->get('CapcoParticipant')?->getValue());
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

                throw new \RuntimeException('Search index unavailable');
            }
        });
        $indexer->method('finishBulk')->willReturnCallback(function (): void {
            if ($this->failIndexRefresh) {
                $this->indexRefreshFailed = true;

                throw new \RuntimeException('Search index unavailable');
            }
        });

        return $indexer;
    }

    /** @return array{Proposal, CollectStep|SelectionStep} */
    private function openStep(bool $selection): array
    {
        $proposal = $this->em->find(Proposal::class, 'proposal2');
        $step = $selection ? $this->em->find(SelectionStep::class, 'selectionstep1') : $proposal->getStep();
        $step->setIsEnabled(true);
        $step->setStartAt(new \DateTime('-1 day'));
        $step->setEndAt(new \DateTime('first day of next month'));
        $step->setVoteType(VoteType::SIMPLE);
        $step->setVotesMin(null);
        $step->setVotesLimit(null);
        $step->setVotesRanking(false);
        $step->setBudget(null);
        $step->setVoteThreshold(null);
        $step->setSecretBallot(false);
        $step->setActionButtonLabel(ActionButtonLabel::SIGN);
        $step->setSendVoteConfirmationEmail(true);
        $step->getRequirements()->clear();
        $step->getProject()->setVisibility(ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $this->em->flush();

        return [$proposal, $step];
    }

    private function participant(): Participant
    {
        $participant = (new Participant())
            ->setEmail($this->uniqueEmail())
            ->setUsername('Voter')
            ->setToken(bin2hex(random_bytes(32)))
        ;
        $this->em->persist($participant);
        $this->em->flush();

        return $participant;
    }

    private function vote(Proposal $proposal, CollectStep|SelectionStep $step, Participant|User $voter): string
    {
        $input = [
            'proposalId' => GlobalId::toGlobalId('Proposal', $proposal->getId()),
            'stepId' => GlobalId::toGlobalId('AbstractStep', $step->getId()),
        ];
        if ($voter instanceof Participant) {
            $input['token'] = base64_encode($voter->getToken());
            $mutation = 'addProposalSmsVote';
        } else {
            $mutation = 'addProposalVote';
        }
        $type = ucfirst($mutation) . 'Input!';
        $data = $this->graphql('mutation($input: ' . $type . ') { ' . $mutation . '(input: $input) { vote { id } } }', ['input' => $input]);

        $voteId = $data[$mutation]['vote']['id'] ?? null;
        self::assertNotNull($voteId, json_encode($data, \JSON_THROW_ON_ERROR));

        return (string) $voteId;
    }

    private function deliverConfirmation(Participant|User $voter): string
    {
        $voter->setLocale('fr-FR');
        $this->em->flush();
        $messages = $this->transport->getSent();
        self::assertCount(1, $messages);
        self::getContainer()->get(MessageBusInterface::class)->dispatch($messages[0]->with(new ReceivedStamp('async')));
        self::assertCount(1, $this->emails->messages);
        $email = $this->emails->messages[0];
        self::assertSame($voter->getEmail(), $email->getTo()[0]->getAddress());
        self::assertStringStartsWith('front.proposal-vote.confirmation-subject ', $email->getSubject());
        $html = new Crawler((string) $email->getHtmlBody());
        self::assertSame('front.proposal-vote.confirmation-title', $html->filter('h1')->text());
        self::assertStringContainsString('front.proposal-vote.confirmation-cancel-until-date', $html->text());
        self::assertStringContainsString('"endDate":"1er ', $html->text());
        $links = $html->filter('a[href*="/proposal-vote/cancel?"]');
        self::assertCount(1, $links);
        self::assertSame($voter instanceof User ? 'global.login_me' : 'front.proposal-vote.confirmation-cancel {"voteType":"sign"}', $links->text());

        return $links->attr('href');
    }

    private function submitLink(string $url): void
    {
        $this->request('GET', $url);
        self::assertResponseIsSuccessful();
        $form = $this->browser->getCrawler()->filter('form')->form();
        $this->request('POST', $form->getUri(), $form->getValues());
        self::assertResponseStatusCodeSame(303);
    }

    private function assertLinkOutcome(bool $withAccount, CollectStep|SelectionStep $step): void
    {
        if ($withAccount) {
            self::assertResponseStatusCodeSame(303);
            $location = $this->browser->getResponse()->headers->get('Location');
            $stepUrl = self::getContainer()->get(UrlResolver::class)->getStepUrl($step);
            $stepPath = parse_url((string) $stepUrl, \PHP_URL_PATH);
            $redirectPath = parse_url((string) $location, \PHP_URL_PATH);
            self::assertIsString($stepPath);
            self::assertIsString($redirectPath);
            self::assertStringEndsWith($stepPath, $redirectPath);
            self::assertNull(parse_url((string) $location, \PHP_URL_QUERY));
        } else {
            $this->assertToast('success', 'cancelled');
        }
    }

    private function assertToast(string $variant, string $status): void
    {
        $location = $this->browser->getResponse()->headers->get('Location');
        self::assertStringContainsString('/project/', $location);
        $queryString = parse_url((string) $location, \PHP_URL_QUERY);
        self::assertIsString($queryString);
        parse_str($queryString, $query);
        $toastParam = $query['toast'] ?? null;
        self::assertIsString($toastParam);
        $toast = json_decode($toastParam, true, 512, \JSON_THROW_ON_ERROR);
        self::assertSame($variant, $toast['variant']);
        self::assertSame('front.proposal-vote.cancellation-' . $status, $toast['message']);
        self::assertSame('sign', $toast['values']['voteType']);
    }

    private function voteExists(string $voteId): bool
    {
        return false !== $this->em->getConnection()->fetchOne('SELECT id FROM votes WHERE id = ?', [$voteId]);
    }

    private function agedLink(string $url, int $age, bool $legacy = false): string
    {
        $queryString = parse_url($url, \PHP_URL_QUERY);
        self::assertIsString($queryString);
        parse_str($queryString, $query);
        $token = $query['token'] ?? null;
        self::assertIsString($token);
        $claims = json_decode(JWT::urlsafeB64Decode(explode('.', $token)[1]), true, 512, \JSON_THROW_ON_ERROR);
        $claims['issuedAt'] -= $age;
        if ($legacy) {
            unset($claims['userId']);
        }
        $privateKey = self::getContainer()->get(ConfigFileSystem::class)->get('jwt/private.pem')->getContent();

        return strtok($url, '?') . '?token=' . JWT::encode($claims, $privateKey, 'RS256');
    }
}
