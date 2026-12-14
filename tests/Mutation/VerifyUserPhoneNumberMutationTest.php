<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\UserPhoneVerificationSms;
use Capco\AppBundle\Fetcher\SmsProviderFetcher;
use Capco\AppBundle\GraphQL\Mutation\Sms\VerifyUserPhoneNumberMutation;
use Capco\AppBundle\Helper\Interfaces\SmsProviderInterface;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class VerifyUserPhoneNumberMutationTest extends IdentityWebTestCase
{
    /** @dataProvider outcomes */
    public function testVerificationPersistsOnlyAnAcceptedPhoneAndSms(string $kind, ?string $error): void
    {
        $user = $this->account()->setPhone(phone: '+33612345678')->setPhoneConfirmed(phoneConfirmed: 'confirmed' === $kind);
        $id = $user->getId();
        $sms = (new UserPhoneVerificationSms())->setUser(user: $user)->setPending()->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-02'));
        $olderSms = (new UserPhoneVerificationSms())->setUser(user: $user)->setPending()->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-01'));
        $other = $this->account()->setPhone(phone: '+33612345679');
        $otherSms = (new UserPhoneVerificationSms())->setUser(user: $other)->setPending()->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-03'));
        $this->em->persist($sms);
        $this->em->persist($olderSms);
        $this->em->persist($otherSms);
        if ('collision' === $kind) {
            $other->setPhone(phone: '+33612345678')->setPhoneConfirmed(phoneConfirmed: true);
        }
        $this->em->flush();
        $smsId = $sms->getId();
        $olderSmsId = $olderSms->getId();
        $otherSmsId = $otherSms->getId();
        $otherId = $other->getId();
        $otherPhone = $other->getPhone();
        $provider = $this->provider(mutation: VerifyUserPhoneNumberMutation::class);
        if ('confirmed' === $kind) {
            $provider->expects(self::never())->method('verifySms');
        } else {
            $provider->expects(self::once())->method('verifySms')->with('+33612345678', '123456')->willReturn('provider' === $kind ? $error : null);
        }
        $this->login(email: $user->getEmail());
        $result = $this->graphql(query: 'mutation($input: VerifyUserPhoneNumberInput!) { verifyUserPhoneNumber(input: $input) { errorCode reconciliationMode user { id } } }', variables: ['input' => ['code' => '123456']])['verifyUserPhoneNumber'];
        self::assertSame($error, $result['errorCode']);
        self::assertSame('NONE', $result['reconciliationMode']);
        self::assertSame(null === $error ? ['id' => GlobalId::toGlobalId(type: 'User', id: $id)] : null, $result['user']);
        $persisted = $this->reload(id: $id);
        self::assertSame(null === $error || 'confirmed' === $kind, $persisted->isPhoneConfirmed());
        self::assertSame(null === $error ? 'APPROVED' : 'PENDING', $this->em->find(className: UserPhoneVerificationSms::class, id: $smsId)->getStatus());
        self::assertSame('PENDING', $this->em->find(className: UserPhoneVerificationSms::class, id: $olderSmsId)->getStatus());
        self::assertSame('PENDING', $this->em->find(className: UserPhoneVerificationSms::class, id: $otherSmsId)->getStatus());
        $persistedOther = $this->em->find(className: User::class, id: $otherId);
        self::assertSame($otherPhone, $persistedOther->getPhone());
        self::assertSame('collision' === $kind, $persistedOther->isPhoneConfirmed());
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function outcomes(): iterable
    {
        yield 'verified' => ['verified', null];

        yield 'already confirmed' => ['confirmed', 'PHONE_ALREADY_CONFIRMED'];

        yield 'invalid code' => ['provider', 'CODE_NOT_VALID'];

        yield 'expired code' => ['provider', 'CODE_EXPIRED'];

        yield 'phone belongs to another account' => ['collision', 'PHONE_ALREADY_USED_BY_ANOTHER_USER'];
    }

    /** @param class-string $mutation */
    private function provider(string $mutation): SmsProviderInterface
    {
        $provider = $this->createMock(SmsProviderInterface::class);
        $fetcher = $this->createStub(SmsProviderFetcher::class);
        $fetcher->method('fetch')->willReturn($provider);
        self::getContainer()->set(id: SmsProviderFetcher::class, service: $fetcher);
        $this->useProviderEnvironment(service: $mutation);

        return $provider;
    }
}
