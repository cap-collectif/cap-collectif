<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\EventReviewStatusType;
use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\EventReview;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Security\EventVoter;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public domain rules with real entities and observable results, without framework interaction counts.
 */
class EventVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCanOnlyViewPublicEvents(): void
    {
        $token = $this->token(user: 'anon.');
        $event = (new Event());
        $event->setEnabled(enabled: true);
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::VIEW_FRONT]));
        foreach ([EventVoter::CREATE, EventVoter::VIEW_ADMIN, EventVoter::EDIT, EventVoter::DELETE, EventVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $event, attributes: [$attribute]));
        }
        $hiddenEvent = (new Event());
        $hiddenEvent->setEnabled(enabled: false);
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $hiddenEvent, attributes: [EventVoter::VIEW_FRONT]));
    }

    /** @dataProvider reviewVisibility */
    public function testAnonymousVisibilityFollowsTheEventReviewEvenWhenEnabled(string $status, int $expected): void
    {
        $event = (new Event())->setEnabled(enabled: true)->setReview(review: (new EventReview())->setStatus(status: $status));
        $voter = new EventVoter(manager: $this->createStub(Manager::class));

        self::assertSame($expected, $voter->vote(token: $this->token(user: 'anon.'), subject: $event, attributes: [EventVoter::VIEW_FRONT]));
    }

    /** @return iterable<string, array{string, int}> */
    public static function reviewVisibility(): iterable
    {
        yield 'approved event' => [EventReviewStatusType::APPROVED, VoterInterface::ACCESS_GRANTED];

        yield 'awaiting review' => [EventReviewStatusType::AWAITING, VoterInterface::ACCESS_DENIED];

        yield 'refused event' => [EventReviewStatusType::REFUSED, VoterInterface::ACCESS_DENIED];
    }

    public function testAdministratorCanManageAnyEvent(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $event = (new Event());
        $token = $this->token(user: $admin);
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        foreach ([EventVoter::CREATE, EventVoter::VIEW_ADMIN, EventVoter::EDIT, EventVoter::DELETE, EventVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [$attribute]));
        }
    }

    public function testProjectAdminCanManageEventsTheyOwnOnly(): void
    {
        $user = (new User());

        $user->addRole(role: 'ROLE_PROJECT_ADMIN');
        $event = (new Event());
        $event->setOwner(owner: $user);
        $event->setEnabled(enabled: false);
        $token = $this->token(user: $user);
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        foreach ([EventVoter::VIEW_FRONT, EventVoter::VIEW_ADMIN, EventVoter::EDIT, EventVoter::DELETE, EventVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [$attribute]));
        }
        $otherEvent = (new Event());
        $otherEvent->setOwner(owner: null);
        $otherEvent->setEnabled(enabled: false);
        foreach ([EventVoter::VIEW_FRONT, EventVoter::VIEW_ADMIN, EventVoter::EDIT, EventVoter::DELETE, EventVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $otherEvent, attributes: [$attribute]));
        }
    }

    /** @dataProvider eventCreationFlags */
    public function testOrdinaryAccountCanCreateEventsOnlyWhenTheFeatureIsEnabled(bool $enabled, int $expected): void
    {
        $user = new User();
        $manager = $this->createStub(Manager::class);
        $manager->method('isActive')->willReturn($enabled);
        $voter = new EventVoter(manager: $manager);

        self::assertSame($expected, $voter->vote(token: $this->token(user: $user), subject: new Event(), attributes: [EventVoter::CREATE]));
    }

    /** @return iterable<string, array{bool, int}> */
    public static function eventCreationFlags(): iterable
    {
        yield 'event creation enabled' => [true, VoterInterface::ACCESS_GRANTED];

        yield 'event creation disabled' => [false, VoterInterface::ACCESS_DENIED];
    }

    public function testOwnerCanManageTheirEventButCannotViewItInAdmin(): void
    {
        $user = (new User());

        $event = (new Event());
        $event->setEnabled(enabled: false);
        $event->setOwner(owner: $user);
        $token = $this->token(user: $user);
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        foreach ([EventVoter::VIEW_FRONT, EventVoter::EDIT, EventVoter::DELETE, EventVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::VIEW_ADMIN]));
    }

    public function testOrganizationMemberCanCreateViewAndEditButCannotDeleteEvent(): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: OrganizationMemberRoleType::USER);
        $user->addMemberOfOrganization(organizationMember: $membership);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $event = (new Event());
        $event->setEnabled(enabled: false);
        $event->setOwner(owner: $organization);

        $token = $this->token(user: $user);
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::CREATE]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::VIEW_FRONT]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::EDIT]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::EXPORT]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::VIEW_ADMIN]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $event, attributes: [EventVoter::DELETE]));
    }

    /** @dataProvider organizationDeletionRoles */
    public function testOrganizationCreatorOrAdminCanDeleteOwnedEvent(string $role): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: $role);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $event = (new Event());
        $event->setOwner(owner: $organization);
        $event->setCreator(creator: OrganizationMemberRoleType::USER === $role ? $user : new User());
        $token = $this->token(user: $user);

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new EventVoter(manager: $this->createStub(Manager::class)))->vote(token: $token, subject: $event, attributes: [EventVoter::DELETE]));
    }

    public function testItAbstainsForUnsupportedSubjectsAndAttributes(): void
    {
        $voter = new EventVoter(manager: $this->createStub(Manager::class));
        $token = $this->createStub(TokenInterface::class);
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new User(), attributes: [EventVoter::CREATE]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new Event(), attributes: ['unknown']));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
