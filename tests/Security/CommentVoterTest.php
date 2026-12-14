<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Security\CommentVoter;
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
class CommentVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCannotDeleteComment(): void
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn('anon.');

        self::assertSame(VoterInterface::ACCESS_DENIED, (new CommentVoter())->vote(token: $token, subject: new ProposalComment(), attributes: [CommentVoter::DELETE]));
    }

    public function testNonAuthorCannotDeleteComment(): void
    {
        $viewer = (new User());

        $author = (new User());
        $comment = (new ProposalComment());
        $comment->setAuthor(author: $author);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);

        self::assertSame(VoterInterface::ACCESS_DENIED, (new CommentVoter())->vote(token: $token, subject: $comment, attributes: [CommentVoter::DELETE]));
    }

    public function testAuthorCanDeleteComment(): void
    {
        $viewer = (new User());
        $comment = (new ProposalComment());
        $comment->setAuthor(author: $viewer);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new CommentVoter())->vote(token: $token, subject: $comment, attributes: [CommentVoter::DELETE]));
    }

    public function testAdminCanDeleteComment(): void
    {
        $viewer = (new User());
        $viewer->addRole(role: 'ROLE_ADMIN');
        $comment = (new ProposalComment());
        $comment->setAuthor(author: null);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);

        self::assertSame(VoterInterface::ACCESS_GRANTED, (new CommentVoter())->vote(token: $token, subject: $comment, attributes: [CommentVoter::DELETE]));
    }

    public function testAbstainsForUnsupportedSubjectAndAttribute(): void
    {
        $token = $this->createStub(TokenInterface::class);

        self::assertSame(VoterInterface::ACCESS_ABSTAIN, (new CommentVoter())->vote(token: $token, subject: new Post(), attributes: ['update']));
    }
}
