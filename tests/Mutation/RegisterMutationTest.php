<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Security\RateLimiter;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;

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
final class RegisterMutationTest extends IdentityWebTestCase
{
    public function testOrganizationRegistrationPersistsMembershipAndConsumesInvitation(): void
    {
        $email = $this->uniqueEmail();
        $creator = $this->account();
        $organization = (new Organization())->setTitle(title: 'Registration organization')->setBody(body: 'Organization')->setEmail(email: $this->uniqueEmail());
        $invitation = (new PendingOrganizationInvitation())->setEmail(email: $email)->setOrganization(organization: $organization)->setCreator(creator: $creator)->setRole(role: 'user')->setToken(token: bin2hex(string: random_bytes(length: 16)))->setExpiresAt(expiresAt: new \DateTime(datetime: '2100-01-01'));
        $this->em->persist($organization);
        $this->em->persist($invitation);
        $this->em->flush();
        $invitationId = $invitation->getId();
        $organizationId = $organization->getId();
        $result = $this->register(email: $email, invitationToken: $invitation->getToken());
        self::assertNull($result['errorsCode']);
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]);
        self::assertInstanceOf(User::class, $user);
        self::assertTrue(password_verify(password: self::PASSWORD, hash: (string) $user->getPassword()));
        $member = $this->em->getRepository(OrganizationMember::class)->findOneBy(criteria: ['user' => $user, 'organization' => $organizationId]);
        self::assertInstanceOf(OrganizationMember::class, $member);
        self::assertSame('user', $member->getRole());
        self::assertNull($this->em->find(className: PendingOrganizationInvitation::class, id: $invitationId));
    }

    public function testRegistrationRateLimitRefusesFourthRequestWithoutCreatingAccount(): void
    {
        $ip = '198.18.' . random_int(min: 0, max: 255) . '.' . random_int(min: 1, max: 254);
        $this->browser->setServerParameter(key: 'REMOTE_ADDR', value: $ip);
        $this->useProviderEnvironment(service: RateLimiter::class);
        $cache = self::getContainer()->get(id: RedisCache::class);
        $key = 'rateLimiterCacheKey-RegisterMutation-' . $ip;

        try {
            for ($attempt = 0; $attempt < 3; ++$attempt) {
                self::assertNull($this->register(email: $this->uniqueEmail())['errorsCode']);
            }
            $email = $this->uniqueEmail();
            $refused = $this->register(email: $email);
            self::assertSame(['RATE_LIMIT_REACHED'], $refused['errorsCode']);
            self::assertNull($refused['user']);
            $this->em->clear();
            self::assertNull($this->em->getRepository(User::class)->findOneBy(criteria: ['email' => $email]));
        } finally {
            $cache->deleteItem($key);
        }
    }
}
