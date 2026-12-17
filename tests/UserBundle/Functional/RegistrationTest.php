<?php

declare(strict_types=1);

namespace Capco\Tests\UserBundle\Functional;

use Capco\UserBundle\Entity\User;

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
final class RegistrationTest extends AccountWebTestCase
{
    private const REGISTER = 'mutation($input: RegisterInput!) { register(input: $input) { user { id } errorsCode } }';

    protected function setUp(): void
    {
        parent::setUp();
        $this->allowRegistrationWithoutCustomResponses();
    }

    public function testRegistrationConfirmationLoginAndConsentPersistence(): void
    {
        $email = $this->uniqueEmail();
        $result = $this->graphql(query: self::REGISTER, variables: ['input' => $this->input(email: $email)])['register'];
        self::assertNull($result['errorsCode']);
        self::assertNotNull($result['user']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        $id = $user->getId();
        $token = $user->getConfirmationToken();
        self::assertNotNull($token);
        self::assertTrue($user->isEnabled());
        self::assertFalse($user->isEmailConfirmed());
        self::assertTrue($user->isConsentInternalCommunication());
        self::assertTrue($user->isConsentExternalCommunication());
        self::assertNotSame(self::PASSWORD, $user->getPassword());
        self::assertTrue(password_verify(password: self::PASSWORD, hash: (string) $user->getPassword()));
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . $token);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertNull($user->getConfirmationToken());
        self::assertNotNull($user->getConfirmedAccountAt());
        self::assertTrue($user->isEmailConfirmed());
        $confirmedAt = $user->getConfirmedAccountAt();
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . $token);
        self::assertTrue($this->browser->getResponse()->isRedirection());
        self::assertEquals($confirmedAt, $this->reload(id: $id)->getConfirmedAccountAt());
        $this->logout();
        $this->login(email: $email);
        $this->logout();
    }

    /**
     * @dataProvider invalidRegistrationInputs
     *
     * @param list<string> $errors
     */
    public function testRejectsInvalidRegistrationWithoutPersistingAccount(string $field, string $value, array $errors): void
    {
        $email = $this->uniqueEmail();
        $input = $this->input(email: $email);
        $input[$field] = $value;
        $this->mailer->expects(self::never())->method('createAndSendMessage');
        $response = $this->graphql(query: self::REGISTER, variables: ['input' => $input]);
        self::assertNull($response['register']['user']);
        self::assertSame($errors, $response['register']['errorsCode']);
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $input['email']]));
        self::assertSame([], $this->messages);
    }

    /** @return iterable<string, array{string, string, list<string>}> */
    public static function invalidRegistrationInputs(): iterable
    {
        yield 'empty username' => ['username', '', ['USERNAME_BLANK']];

        yield 'invalid email' => ['email', 'invalid-address', ['EMAIL_THROWABLE']];

        yield 'empty password' => ['plainPassword', '', ['PASSWORD_BLANK']];

        yield 'short password' => ['plainPassword', 'Aa1', []];
    }

    /** @dataProvider incompletePasswords */
    public function testCharacterizationGapRegistrationAcceptsIncompletePasswordComplexity(string $password): void
    {
        $email = $this->uniqueEmail();
        $input = $this->input(email: $email);
        $input['plainPassword'] = $password;
        $payload = $this->graphql(query: self::REGISTER, variables: ['input' => $input])['register'];
        self::assertNull($payload['errorsCode']);
        self::assertNotNull($payload['user']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue(password_verify(password: $password, hash: (string) $user->getPassword()));
    }

    /** @return iterable<string, array{string}> */
    public static function incompletePasswords(): iterable
    {
        yield 'missing digit' => ['PasswordOnly'];

        yield 'missing uppercase' => ['password123'];

        yield 'missing lowercase' => ['PASSWORD123'];
    }

    public function testRegistrationDisabledDoesNotCreateAnAccount(): void
    {
        $this->setFeature(feature: 'registration', enabled: false);
        $email = $this->uniqueEmail();
        $response = $this->graphResponse(query: self::REGISTER, variables: ['input' => $this->input(email: $email)]);
        self::assertSame(['REGISTER_FEATURE_NOT_ENABLED'], $response['data']['register']['errorsCode']);
        self::assertNull($response['data']['register']['user']);
        $this->em->clear();
        self::assertNull($this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]));
    }

    public function testCanonicalEmailCollisionDoesNotCreateASecondAccount(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $this->mailer->expects(self::never())->method('createAndSendMessage');
        $payload = $this->graphql(query: self::REGISTER, variables: ['input' => $this->input(email: strtoupper(string: (string) $user->getEmail()))])['register'];
        self::assertNull($payload['user']);
        self::assertContains('EMAIL_ALREADY_USED', $payload['errorsCode']);
        self::assertSame($email, $this->reload(id: $id)->getEmail());
        $accounts = $this->em->getRepository(User::class)->findBy(criteria: ['emailCanonical' => $email]);
        $transform = static fn (User $account): string => $account->getId();

        $mappedAccounts = [];

        foreach ($accounts as $key => $account) {
            $mappedAccounts[$key] = $transform(account: $account);
        }

        self::assertSame([$id], $mappedAccounts);
        self::assertSame([], $this->messages);
    }

    public function testInvalidConfirmationDoesNotChangeUnconfirmedAccount(): void
    {
        $user = $this->account();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $this->em->flush();
        $id = $user->getId();
        $token = $user->getConfirmationToken();
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . str_repeat(string: 'b', times: 43));
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertFalse($user->isEmailConfirmed());
        self::assertSame($token, $user->getConfirmationToken());
        self::assertNull($user->getConfirmedAccountAt());
        $this->assertViewer(authenticated: false);
    }

    /** @dataProvider initialPasswordRequests */
    public function testConfirmationWithoutPasswordRedirectsToPasswordReset(bool $deliveryFailed, bool $active): void
    {
        $user = $this->account();
        $id = $user->getId();
        $user->setPassword(password: null);
        $user->setEnabled(enabled: false);
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $user->setResetPasswordToken(token: 'reset-confirmed-account');
        $requestedAt = new \DateTime(datetime: '-1 minute');
        if ($active) {
            $user->setPasswordRequestedAt(passwordRequestedAt: $requestedAt);
        }
        $this->em->flush();

        if ($deliveryFailed) {
            $this->mailer->expects(self::once())->method('createAndSendMessage')->willThrowException(new \RuntimeException(message: 'Transport unavailable'));
            $this->request(method: 'POST', uri: '/resetting/send-email', parameters: ['email' => $user->getEmail()]);
            $user = $this->reload(id: $id);
            self::assertNull($user->getResetPasswordToken());
            self::assertNull($user->getPasswordRequestedAt());
        }

        $this->request(method: 'GET', uri: '/account/email_confirmation/' . $user->getConfirmationToken());

        self::assertSame(302, $this->browser->getResponse()->getStatusCode());
        $user = $this->reload(id: $id);
        self::assertNotEmpty($user->getResetPasswordToken());
        self::assertNotNull($user->getPasswordRequestedAt());
        self::assertStringEndsWith('/resetting/reset/' . $user->getResetPasswordToken(), $this->browser->getResponse()->headers->get(key: 'Location'));
        if ($active) {
            self::assertSame('reset-confirmed-account', $user->getResetPasswordToken());
            self::assertSame($requestedAt->getTimestamp(), $user->getPasswordRequestedAt()->getTimestamp());
        } else {
            self::assertNotSame('reset-confirmed-account', $user->getResetPasswordToken());
        }
        self::assertTrue($user->isEnabled());
        self::assertTrue($user->isEmailConfirmed());
        self::assertNull($user->getPassword());
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function initialPasswordRequests(): iterable
    {
        yield 'CSV account with an undated token' => [false, false];

        yield 'cancelled after delivery failure' => [true, false];

        yield 'active request keeps its original expiry' => [false, true];
    }

    public function testCharacterizationGapOldConfirmationTokenRemainsValid(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $user->setConfirmationToken(confirmationToken: str_repeat(string: 'a', times: 43));
        $user->setEmailConfirmationSentAt(date: new \DateTime(datetime: '2000-01-01 00:00:00 UTC'));
        $this->em->flush();
        $this->request(method: 'GET', uri: '/account/email_confirmation/' . $user->getConfirmationToken());
        self::assertTrue($this->browser->getResponse()->isRedirection());
        $user = $this->reload(id: $id);
        self::assertTrue($user->isEmailConfirmed());
        self::assertNull($user->getConfirmationToken());
    }

    /** @return array<string, mixed> */
    private function input(string $email): array
    {
        return [
            'email' => $email, 'username' => 'New account', 'plainPassword' => self::PASSWORD,
            'responses' => [], 'captcha' => 'test', 'consentInternalCommunication' => true,
            'consentExternalCommunication' => true,
        ];
    }
}
