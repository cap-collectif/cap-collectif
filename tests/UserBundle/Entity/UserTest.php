<?php

namespace Capco\Tests\UserBundle\Entity;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Utils\Canonicalizer;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public domain rules with real entities and observable results, without framework interaction counts.
 */
class UserTest extends TestCase
{
    public function testSecurityIdentifierUsesEmailAndAllowsAnonymizedIdentity(): void
    {
        $user = new User();
        self::assertSame('', $user->getUserIdentifier());
        $user->setEmail(email: 'Person@example.com');
        self::assertSame('Person@example.com', $user->getUserIdentifier());
        $user->setEmail(email: null);
        self::assertSame('', $user->getUserIdentifier());
    }

    public function testSecurityIdentityComparisonRejectsDeletedAndDifferentAccounts(): void
    {
        $user = (new User())->setId(id: 'account-one');
        $sameIdentity = (new User())->setId(id: 'account-one');
        self::assertTrue($user->isEqualTo(user: $sameIdentity));
        self::assertFalse($user->isEqualTo(user: (new User())->setId(id: 'account-two')));
        $sameIdentity->setDeletedAccountAt(date: new \DateTime(datetime: '2026-01-01 00:00:00 UTC'));
        self::assertFalse($user->isEqualTo(user: $sameIdentity));
    }

    public function testEmailLessSsoAccountsHaveDistinctStableSecurityIdentifiers(): void
    {
        $facebookUser = (new User())->setId(id: 'facebook-account')->setUsername(username: 'Same name');
        $facebookUser->setFacebookId(facebook_id: 'facebook-subject');
        $openidUser = (new User())->setId(id: 'openid-account')->setUsername(username: 'Same name')->setOpenId(openId: 'openid-subject');

        self::assertSame('user:facebook-account', $facebookUser->getUserIdentifier());
        self::assertSame('user:openid-account', $openidUser->getUserIdentifier());
        $facebookUser->setUsername(username: 'New display name');
        self::assertSame('user:facebook-account', $facebookUser->getUserIdentifier());
        $facebookUser->setEmail(email: 'Person@example.com');
        self::assertSame('Person@example.com', $facebookUser->getUserIdentifier());
        $facebookUser->setEmail(email: null);
        self::assertSame('user:facebook-account', $facebookUser->getUserIdentifier());
    }

    public function testEmailConfirmationIsIndependentOfEnabledAndLockedStates(): void
    {
        $user = new User();
        self::assertFalse($user->isEnabled());
        self::assertFalse($user->isLocked());
        self::assertTrue($user->isEmailConfirmed());
        $user->setConfirmationToken(confirmationToken: 'confirmation');
        $user->setEnabled(enabled: true);
        self::assertFalse($user->isEmailConfirmed());
        $user->setConfirmationToken(confirmationToken: null);
        $user->setLocked(value: true);
        self::assertTrue($user->isEmailConfirmed());
        self::assertTrue($user->isEnabled());
        self::assertTrue($user->isLocked());
    }

    /** @dataProvider canonicalIdentities */
    public function testCanonicalizationLowercasesIdentityWithoutTrimming(string $identity, string $expected): void
    {
        self::assertSame($expected, Canonicalizer::canonicalizeString(string: $identity));
    }

    /** @return iterable<string, array{string, string}> */
    public static function canonicalIdentities(): iterable
    {
        yield 'email with surrounding spaces' => [' MiXeD@gmail.com ', ' mixed@gmail.com '];

        yield 'username with surrounding spaces' => [' MiXeD Username ', ' mixed username '];
    }

    public function testContributionsIncludeOpinions(): void
    {
        $user = new User();
        $opinion = new Opinion();
        $user->setOpinions(opinions: new ArrayCollection(elements: [$opinion]));

        self::assertSame([$opinion], $user->getContributions());
    }
}
