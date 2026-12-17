<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\PasswordResetService;
use PHPUnit\Framework\MockObject\Stub;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Component\Messenger\Worker;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises account contracts through HTTP with fresh database reads, transactional cleanup and external boundary doubles.
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 */
final class PasswordTest extends AccountWebTestCase
{
    private const CHANGE = 'mutation($input: UpdateProfilePasswordInput!) { updateProfilePassword(input: $input) { user { id } error } }';
    private const RESET = 'mutation($input: ResetPasswordInput!) { resetPassword(input: $input) { user { id } error errorCode } }';
    private const NEW_PASSWORD = 'Changed456!';

    /** @var Indexer&Stub */
    private Indexer $indexer;

    public function testPasswordChangeUsesRealValidationAndHashing(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $payload = $this->change(current: self::PASSWORD, new: self::NEW_PASSWORD);
        self::assertNull($payload['error']);
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $this->reload(id: $id)->getPassword()));
        self::assertSame([['type' => 'user.password', 'body' => ['userId' => $id]]], $this->messages);
        $this->logout();
        $this->login(email: $email, password: self::PASSWORD, accepted: false);
        $this->login(email: $email, password: self::NEW_PASSWORD);
    }

    /** @dataProvider invalidPasswordChanges */
    public function testRejectedPasswordChangeKeepsPersistedHash(string $current, string $new): void
    {
        $user = $this->account();
        $id = $user->getId();
        $hash = $user->getPassword();
        $this->login(email: $user->getEmail());
        // The current API exposes the same message for both validation failures.
        $payload = $this->change(current: $current, new: $new);
        self::assertSame('user.password.not_current', $payload['error']);
        self::assertSame(base64_encode(string: 'User:' . $id), $payload['user']['id']);
        self::assertSame($hash, $this->reload(id: $id)->getPassword());
        self::assertSame([], $this->messages);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidPasswordChanges(): iterable
    {
        yield 'wrong current password' => ['wrong', self::NEW_PASSWORD];

        yield 'invalid new password' => [self::PASSWORD, 'weak'];
    }

    public function testResetRequestsHideUnknownEmailAndThrottleRepeatedEmail(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->mailer->expects(self::once())->method('createAndSendMessage');
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        $knownLocation = $this->browser->getResponse()->headers->get(key: 'Location');
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertNotNull($user->getResetPasswordToken());
        self::assertNotNull($user->getPasswordRequestedAt());
        $token = $user->getResetPasswordToken();
        $requestedAt = $user->getPasswordRequestedAt();
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        self::assertSame($knownLocation, $this->browser->getResponse()->headers->get(key: 'Location'));
        $user = $this->reload(id: $id);
        self::assertSame($token, $user->getResetPasswordToken());
        self::assertEquals($requestedAt, $user->getPasswordRequestedAt());
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $this->uniqueEmail()]);
        self::assertSame($knownLocation, $this->browser->getResponse()->headers->get(key: 'Location'));
    }

    /** @dataProvider resetEmailCasing */
    public function testResetRequestFindsAnEmailWithDifferentCasing(bool $uppercaseStoredEmail): void
    {
        $email = $this->uniqueEmail();
        $storedEmail = $uppercaseStoredEmail ? strtoupper(string: $email) : $email;
        $submittedEmail = $uppercaseStoredEmail ? $email : strtoupper(string: $email);
        $user = $this->account(email: $storedEmail);
        $id = $user->getId();
        self::assertSame($email, $user->getEmailCanonical());
        $this->mailer->expects(self::once())->method('createAndSendMessage');

        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $submittedEmail]);

        self::assertTrue($this->browser->getResponse()->isRedirection());
        $persisted = $this->reload(id: $id);
        self::assertSame($storedEmail, $persisted->getEmail());
        self::assertNotNull($persisted->getResetPasswordToken());
        self::assertNotNull($persisted->getPasswordRequestedAt());
    }

    /** @return iterable<string, array{bool}> */
    public static function resetEmailCasing(): iterable
    {
        yield 'lowercase request, uppercase stored email' => [true];

        yield 'uppercase request, lowercase stored email' => [false];
    }

    public function testAcceptedResetRequestReplacesExpiredToken(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $token = $user->getResetPasswordToken();
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime(datetime: '2000-01-01 00:00:00 UTC'));
        $this->em->flush();
        $this->mailer->expects(self::once())->method('createAndSendMessage');
        $beforeRequest = new \DateTimeImmutable();
        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $user->getEmail()]);
        $afterRequest = new \DateTimeImmutable();
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertNotNull($user->getResetPasswordToken());
        self::assertNotSame($token, $user->getResetPasswordToken());
        self::assertNotNull($user->getPasswordRequestedAt());
        self::assertGreaterThanOrEqual($beforeRequest->getTimestamp(), $user->getPasswordRequestedAt()->getTimestamp());
        self::assertLessThanOrEqual($afterRequest->getTimestamp(), $user->getPasswordRequestedAt()->getTimestamp());
    }

    public function testGraphqlResetConfirmsAnUnconfirmedAccount(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $email = $user->getEmail();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $user->setEnabled(enabled: false);
        $this->em->flush();
        self::assertNull($this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD)['error']);
        $user = $this->reload(id: $id);
        self::assertTrue($user->isEnabled());
        self::assertTrue($user->isEmailConfirmed());
        self::assertNotNull($user->getConfirmedAccountAt());
        $this->logout();
        $this->login(email: $email, password: self::NEW_PASSWORD);
    }

    /** @dataProvider resetChannels */
    public function testCompletedResetReportsUnavailableLogin(bool $graphql): void
    {
        $user = $this->resetAccount();
        $user->setEnabled(enabled: false);
        $this->em->flush();

        if ($graphql) {
            $result = $this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);
            self::assertSame('PASSWORD_CHANGED_LOGIN_UNAVAILABLE', $result['errorCode']);
            self::assertNull($result['user']);
        } else {
            $this->submitHttpReset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);
            self::assertTrue($this->browser->getResponse()->isRedirection());
            $flashes = $this->browser->getRequest()->getSession()->getFlashBag();
            self::assertNotEmpty($flashes->peek(type: 'user_success'));
            self::assertNotEmpty($flashes->peek(type: 'danger'));
        }

        $updated = $this->reload(id: $user->getId());
        self::assertFalse($updated->isEnabled());
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $updated->getPassword()));
        self::assertNull($updated->getResetPasswordToken());
        $this->assertViewer(authenticated: false);
    }

    /** @return iterable<string, array{bool}> */
    public static function resetChannels(): iterable
    {
        yield 'GraphQL' => [true];

        yield 'Web' => [false];
    }

    public function testResetPublishesEligibleContributionsImmediatelyOnConfirmation(): void
    {
        $transport = new InMemoryTransport();
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $transport);
        $user = $this->resetAccount();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $form = (new ProposalForm())->setTitle(title: 'Contributions')->setOwner(owner: $user);
        $proposal = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Ready');
        $this->em->persist($form);
        $this->em->persist($proposal);
        $this->em->flush();
        $this->em->clear();

        $result = $this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);

        self::assertNull($result['errorCode']);
        self::assertTrue($this->reload(id: $user->getId())->isEmailConfirmed());
        self::assertNotNull($this->em->find(className: Proposal::class, id: $proposal->getId())->getPublishedAt());
        self::assertCount(0, $transport->getSent());
    }

    public function testResetConfirmsPendingModerationAfterCollectStepClosesWithoutPublishing(): void
    {
        $user = $this->resetAccount();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $form = (new ProposalForm())->setTitle(title: 'Contributions')->setOwner(owner: $user);
        $step = $this->openCollectStep(form: $form);

        // The moderation policy is stored on each proposal at submission.
        $ordinary = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Ordinary');
        $this->em->persist($ordinary);
        $step->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $pending = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Pending');
        $this->em->persist($pending);
        $step->setEndAt(endAt: new \DateTime(datetime: '-1 day'));
        $this->em->flush();
        $this->em->clear();
        $this->messages = [];

        $indexed = [];
        $this->indexer->method('index')->willReturnCallback(static function (string $class, string $id) use (&$indexed): void {
            $indexed[] = [$class, $id];
        });
        $result = $this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);

        self::assertNull($result['errorCode']);
        self::assertTrue($this->reload(id: $user->getId())->isEmailConfirmed());
        $pending = $this->em->find(className: Proposal::class, id: $pending->getId());
        self::assertFalse($pending->getStep()->isOpen());
        self::assertTrue($pending->isPendingPriorModerationDecision());
        self::assertNull($pending->getPublishedAt());
        self::assertNull($this->em->find(className: Proposal::class, id: $ordinary->getId())->getPublishedAt());
        self::assertEqualsCanonicalizing([[Proposal::class, $pending->getId()], [Proposal::class, $ordinary->getId()]], $indexed);
        $events = array_filter(array: $this->messages, callback: static fn (array $message): bool => CapcoAppBundleMessagesTypes::PROPOSAL_CREATE === $message['type']);
        self::assertSame([['proposalId' => $pending->getId()]], array_column(array: $events, column_key: 'body'));
    }

    public function testWorkerRecoversPublicationAfterIndexingResumes(): void
    {
        $transport = new InMemoryTransport(serializer: new PhpSerializer());
        self::getContainer()->set(id: 'test.messenger.transport.async', service: $transport);
        $batches = [];
        $this->indexer->method('index')->willReturnCallback(function (string $class, string $id): void {
            $this->indexer->currentDeleteBulk[] = $id;
        });
        $this->indexer->method('finishBulk')->willReturnCallback(function () use (&$batches): void {
            $batches[] = $this->indexer->currentDeleteBulk;
            if (\count(value: $batches) <= 2) {
                throw new \RuntimeException(message: 'Index unavailable');
            }
            $this->indexer->discardBulk();
        });

        $user = $this->resetAccount();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $form = (new ProposalForm())->setTitle(title: 'Contributions')->setOwner(owner: $user);
        $publishedAt = new \DateTime(datetime: '2020-01-01');
        $published = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Published')->setPublishedAt(publishedAt: $publishedAt);
        $moderatedForm = (new ProposalForm())->setTitle(title: 'Moderated')->setOwner(owner: $user);
        $this->openCollectStep(form: $moderatedForm)->setIsProposalModerationEnabled(isProposalModerationEnabled: true);
        $pending = (new Proposal())->setProposalForm(proposalForm: $moderatedForm)->setAuthor(author: $user)->setTitle(title: 'Pending');
        $new = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'New contribution');
        $draft = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Draft')->setDraft(draft: true);
        $changed = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $user)->setTitle(title: 'Changed before retry');
        foreach ([$form, $published, $pending, $new, $draft, $changed] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();
        $this->em->clear();
        $this->messages = [];

        $result = $this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);
        self::assertNull($result['errorCode']);
        self::assertNull($result['error']);
        self::assertCount(2, $transport->getSent());
        self::assertSame([$pending->getId()], $batches[0]);
        self::assertEqualsCanonicalizing([$published->getId(), $new->getId(), $changed->getId()], $batches[1]);
        self::assertSame([], $this->indexer->currentDeleteBulk);
        $this->assertViewer(authenticated: true, accountId: $user->getId());
        $updated = $this->reload(id: $user->getId());
        self::assertNull($updated->getResetPasswordToken());
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $updated->getPassword()));

        $storedForm = $this->em->find(className: ProposalForm::class, id: $form->getId());
        $this->em->find(className: ProposalForm::class, id: $moderatedForm->getId())->getStep()->setEndAt(endAt: new \DateTime(datetime: '-1 day'));
        $later = (new Proposal())->setProposalForm(proposalForm: $storedForm)->setAuthor(author: $updated)->setTitle(title: 'Later')->setDraft(draft: true);
        $this->em->persist($later);
        $later->setDraft(draft: false);
        $this->em->find(className: Proposal::class, id: $changed->getId())->setDraft(draft: true);
        $this->em->flush();
        $this->em->clear();
        $bus = self::getContainer()->get(id: MessageBusInterface::class);
        self::assertInstanceOf(MessageBusInterface::class, $bus);
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(eventName: WorkerRunningEvent::class, listener: static function (WorkerRunningEvent $event): void {
            if ($event->isWorkerIdle()) {
                $event->getWorker()->stop();
            }
        });
        (new Worker(receivers: ['async' => $transport], bus: $bus, eventDispatcher: $dispatcher))->run(options: ['sleep' => 0]);

        self::assertCount(2, $transport->getAcknowledged());
        self::assertCount(0, $transport->getRejected());
        self::assertSame([$pending->getId()], $batches[2]);
        self::assertEqualsCanonicalizing([$published->getId(), $new->getId()], $batches[3]);
        $this->em->clear();
        foreach ([$draft, $changed, $later] as $excluded) {
            self::assertNull($this->em->find(className: Proposal::class, id: $excluded->getId())->getPublishedAt());
        }
        self::assertEquals($publishedAt, $this->em->find(className: Proposal::class, id: $published->getId())->getPublishedAt());
        self::assertNotNull($this->em->find(className: Proposal::class, id: $new->getId())->getPublishedAt());
        self::assertTrue($this->em->find(className: Proposal::class, id: $pending->getId())->isPendingPriorModerationDecision());
        $events = array_filter(array: $this->messages, callback: static fn (array $message): bool => CapcoAppBundleMessagesTypes::PROPOSAL_CREATE === $message['type']);
        self::assertSame([['proposalId' => $pending->getId()]], array_column(array: $events, column_key: 'body'));
    }

    public function testDeliveryFailureAllowsANewRequest(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->mailer->expects(self::exactly(2))->method('createAndSendMessage')->willReturnOnConsecutiveCalls(
            self::throwException(new \RuntimeException(message: 'Transport unavailable')),
            true
        );

        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        $failed = $this->reload(id: $id);
        self::assertNull($failed->getResetPasswordToken());
        self::assertNull($failed->getPasswordRequestedAt());

        $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $email]);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertNotNull($this->reload(id: $id)->getResetPasswordToken());
    }

    /** @dataProvider rejectedResets */
    public function testRejectedResetDoesNotChangeAccount(bool $unknownToken, string $password, string $error): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $user = $this->reload(id: $id);
        $hash = $user->getPassword();
        $token = $user->getResetPasswordToken();
        $requestedAt = $user->getPasswordRequestedAt();
        $this->mailer->expects(self::never())->method('createAndSendMessage');
        $result = $this->reset(token: $unknownToken ? 'unknown-token' : $token, password: $password);
        self::assertSame($error, $result['error']);
        self::assertSame($unknownToken ? 'INVALID_OR_EXPIRED_TOKEN' : 'INVALID_PASSWORD', $result['errorCode']);
        $this->assertViewer(authenticated: false);
        self::assertSame([], $this->messages);
        $user = $this->reload(id: $id);
        self::assertSame($hash, $user->getPassword());
        self::assertSame($token, $user->getResetPasswordToken());
        self::assertEquals($requestedAt, $user->getPasswordRequestedAt());
    }

    /** @return iterable<string, array{bool, string, string}> */
    public static function rejectedResets(): iterable
    {
        yield 'unknown token' => [true, self::NEW_PASSWORD, 'The password reset link is invalid or has expired.'];

        yield 'invalid password' => [false, 'weak', 'Form not valid.'];
    }

    public function testHttpResetRejectsUnknownTokenWithoutAuthenticating(): void
    {
        $this->request(method: 'GET', uri: '/resetting/reset/unknown-token');
        self::assertSame(404, $this->browser->getResponse()->getStatusCode());
        $this->assertViewer(authenticated: false);
    }

    public function testExpiredRequestRedirectsToTheResetRequestForm(): void
    {
        $user = (new User())
            ->setResetPasswordToken(token: 'fixture')
            ->setPasswordRequestedAt(passwordRequestedAt: new \DateTime(datetime: '2000-01-01 UTC'))
        ;
        $users = $this->createStub(UserRepository::class);
        $users->method('findOneBy')->willReturn($user);
        self::getContainer()->set(id: UserRepository::class, service: $users);

        $this->request(method: 'GET', uri: '/resetting/reset/fixture');

        self::assertResponseRedirects(expectedLocation: '/resetting/request');
    }

    public function testGraphqlResetClearsTheStoredRequest(): void
    {
        $user = $this->resetAccount();
        $confirmedAt = new \DateTime(datetime: '2020-01-01');
        $user->setConfirmedAccountAt(confirmedAccountAt: $confirmedAt);
        $this->em->flush();
        $id = $user->getId();
        $token = $user->getResetPasswordToken();

        self::assertNull($this->reset(token: $token, password: self::NEW_PASSWORD)['error']);

        $user = $this->reload(id: $id);
        self::assertEquals($confirmedAt, $user->getConfirmedAccountAt());
        $this->assertResetConsumed(user: $user);
    }

    public function testHttpResetClearsTheStoredRequest(): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $token = $user->getResetPasswordToken();

        $this->submitHttpReset(token: $token, password: self::NEW_PASSWORD);

        self::assertTrue($this->browser->getResponse()->isRedirection());
        $this->assertResetConsumed(user: $this->reload(id: $id));
    }

    /** @dataProvider passwordUpdates */
    public function testOtherSessionsAreInvalidatedAfterPasswordUpdate(string $operation): void
    {
        $user = $this->resetAccount();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $firstSessionId = $this->browser->getRequest()->getSession()->getId();
        $firstCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: []);
        $this->login(email: $email);
        self::assertNotSame($firstSessionId, $this->browser->getRequest()->getSession()->getId());
        if ('change' === $operation) {
            self::assertNull($this->change(current: self::PASSWORD, new: self::NEW_PASSWORD)['error']);
        } elseif ('graphql-reset' === $operation) {
            self::assertNull($this->reset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD)['error']);
        } else {
            $this->submitHttpReset(token: $user->getResetPasswordToken(), password: self::NEW_PASSWORD);
            self::assertTrue($this->browser->getResponse()->isRedirection());
        }
        $this->assertViewer(authenticated: true, accountId: $id);
        $currentCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: $firstCookies);
        $this->assertViewer(authenticated: false);
        $this->selectSession(cookies: $currentCookies);
        $this->assertViewer(authenticated: true, accountId: $id);
    }

    /** @return iterable<string, array{string}> */
    public static function passwordUpdates(): iterable
    {
        yield 'password change' => ['change'];

        yield 'GraphQL password reset' => ['graphql-reset'];

        yield 'HTTP password reset' => ['http-reset'];
    }

    public function testSecondSessionIsInvalidatedAfterAccountAnonymization(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->login(email: $email);
        $firstSessionId = $this->browser->getRequest()->getSession()->getId();
        $firstCookies = $this->browser->getCookieJar()->all();
        $this->selectSession(cookies: []);
        $this->login(email: $email);
        self::assertNotSame($firstSessionId, $this->browser->getRequest()->getSession()->getId());
        $payload = $this->graphql(query: 'mutation { deleteAccount(input: {type: SOFT}) { errorCode userId } }')['deleteAccount'];
        self::assertNull($payload['errorCode']);
        self::assertSame(base64_encode(string: 'User:' . $id), $payload['userId']);
        self::assertNull($this->reload(id: $id)->getEmail());
        $this->selectSession(cookies: $firstCookies);
        $this->assertViewer(authenticated: false);
        $this->login(email: $email, password: self::PASSWORD, accepted: false);
    }

    protected function createIndexer(): Indexer
    {
        $this->indexer = $this->createPartialMock(Indexer::class, ['index', 'finishBulk']);

        return $this->indexer;
    }

    /** @param array<Cookie> $cookies */
    private function selectSession(array $cookies): void
    {
        // With a shared kernel, reset the session ID so the listener reads this browser's cookies.
        $session = $this->browser->getRequest()->getSession();
        if ($session->isStarted()) {
            $session->save();
        }
        $session->setId(id: '');
        $this->browser->getCookieJar()->clear();
        foreach ($cookies as $cookie) {
            $this->browser->getCookieJar()->set(cookie: $cookie);
        }
    }

    /** @return array<string, mixed> */
    private function change(string $current, string $new): array
    {
        return $this->graphql(query: self::CHANGE, variables: ['input' => ['current_password' => $current, 'new_password' => $new]])['updateProfilePassword'];
    }

    /** @return array<string, mixed> */
    private function reset(string $token, string $password): array
    {
        return $this->graphql(query: self::RESET, variables: ['input' => ['token' => $token, 'password' => $password]])['resetPassword'];
    }

    private function openCollectStep(ProposalForm $form): CollectStep
    {
        $step = (new CollectStep())
            ->setTitle(title: 'Collect')
            ->setLabel(label: 'Collect')
            ->setProposalForm(proposalForm: $form)
            ->setStartAt(startAt: new \DateTime(datetime: '-2 days'))
            ->setEndAt(endAt: new \DateTime(datetime: '+1 day'))
        ;
        $this->em->persist($form);
        $this->em->persist($step);

        return $step;
    }

    private function assertResetConsumed(User $user): void
    {
        self::assertTrue(password_verify(password: self::NEW_PASSWORD, hash: (string) $user->getPassword()));
        self::assertNull($user->getResetPasswordToken());
        self::assertNull($user->getPasswordRequestedAt());
        $reset = self::getContainer()->get(id: PasswordResetService::class);
        self::assertInstanceOf(PasswordResetService::class, $reset);
        self::assertFalse($reset->hasActiveResetRequest(user: $user));
    }

    private function resetAccount(): User
    {
        $user = $this->account();
        $user->setResetPasswordToken(token: bin2hex(string: random_bytes(length: 16)));
        $user->setPasswordRequestedAt(passwordRequestedAt: new \DateTime());
        $this->em->flush();

        return $user;
    }

    private function submitHttpReset(string $token, string $password): void
    {
        $this->request(method: 'GET', uri: '/resetting/reset/' . $token);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        // The page renders React rather than a form, so obtain the real form's CSRF token.
        $stack = self::getContainer()->get(id: 'request_stack');
        $stack->push($this->browser->getRequest());

        try {
            $csrfToken = self::getContainer()->get(id: 'security.csrf.token_manager')->getToken('recreate_password_form')->getValue();
            $this->browser->getRequest()->getSession()->save();
        } finally {
            $stack->pop();
        }
        $this->request(method: 'POST', uri: '/resetting/reset/' . $token, parameters: [
            'recreate_password_form' => ['_token' => $csrfToken, 'plainPassword' => ['first' => $password, 'second' => $password]],
        ]);
    }
}
