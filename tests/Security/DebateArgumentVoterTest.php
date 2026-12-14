<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Security\DebateArgumentVoter;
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
class DebateArgumentVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCannotUpdateDeleteOrParticipate(): void
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn('anon.');
        $voter = new DebateArgumentVoter();
        $argument = (new DebateArgument(debate: new Debate()));

        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::UPDATE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::DELETE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: new DebateAnonymousArgument(debate: new Debate()), attributes: [DebateArgumentVoter::PARTICIPATE]));
    }

    public function testAuthorCanUpdateAndDeleteTheirArgument(): void
    {
        $user = (new User());

        $argument = (new DebateArgument(debate: new Debate()));
        $argument->setAuthor(author: $user);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        $voter = new DebateArgumentVoter();

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::UPDATE]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::DELETE]));
    }

    public function testAdministratorCanDeleteAnotherUsersArgument(): void
    {
        $user = (new User());
        $user->addRole(role: 'ROLE_ADMIN');
        $argument = (new DebateArgument(debate: new Debate()));
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new DebateArgumentVoter())->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::DELETE]));
    }

    /** @dataProvider participationRoles */
    public function testParticipationFollowsDebateAvailabilityEvenForAnAdministrator(string $role): void
    {
        $user = new User();
        $user->addRole(role: $role);
        $debate = (new Debate());
        $argument = (new DebateArgument(debate: new Debate()));
        $argument->setDebate(debate: $debate);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        $voter = new DebateArgumentVoter();
        $this->attachDebateToProject(debate: $debate, project: new Project());

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::PARTICIPATE]));
        $debate->getStep()->setTimeless(timeless: false)->setEndAt(endAt: new \DateTime(datetime: '2000-01-01'));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::PARTICIPATE]));
    }

    /** @return iterable<string, array{string}> */
    public static function participationRoles(): iterable
    {
        yield 'ordinary participant' => ['ROLE_USER'];

        yield 'administrator participant' => ['ROLE_ADMIN'];
    }

    /** @dataProvider otherAuthors */
    public function testAnotherAuthorsArgumentCannotBeUpdatedAndOnlyAdminsCanDeleteIt(string $role, int $deleteVote): void
    {
        $viewer = (new User())->setId(id: 'viewer-id')->addRole(role: $role);
        $author = (new User())->setId(id: 'author-id');
        $argument = (new DebateArgument(debate: new Debate()))->setAuthor(author: $author);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);
        $voter = new DebateArgumentVoter();

        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::UPDATE]));
        self::assertSame($deleteVote, $voter->vote(token: $token, subject: $argument, attributes: [DebateArgumentVoter::DELETE]));
    }

    /** @return iterable<string, array{string, int}> */
    public static function otherAuthors(): iterable
    {
        yield 'ordinary account' => ['ROLE_USER', VoterInterface::ACCESS_DENIED];

        yield 'project administrator' => ['ROLE_PROJECT_ADMIN', VoterInterface::ACCESS_DENIED];

        yield 'global administrator' => ['ROLE_ADMIN', VoterInterface::ACCESS_GRANTED];
    }

    public function testItAbstainsForUnsupportedSubjectsAndAttributes(): void
    {
        $token = $this->createStub(TokenInterface::class);
        $voter = new DebateArgumentVoter();

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new User(), attributes: [DebateArgumentVoter::UPDATE]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new DebateArgument(debate: new Debate()), attributes: ['unknown']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new DebateAnonymousArgument(debate: new Debate()), attributes: [DebateArgumentVoter::UPDATE]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new DebateAnonymousArgument(debate: new Debate()), attributes: [DebateArgumentVoter::DELETE]));
    }
}
