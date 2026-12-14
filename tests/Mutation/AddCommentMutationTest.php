<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\Mutation\AddCommentMutation;
use Capco\Tests\IdentityWebTestCase;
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
final class AddCommentMutationTest extends IdentityWebTestCase
{
    /** @dataProvider commentStates */
    public function testAnonymousCommentsArePersistedOnlyWhenTheTargetAcceptsThem(string $kind, ?string $error): void
    {
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $form->setCommentable('closed' !== $kind);
        $proposal = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $this->account())->setTitle(title: 'Comment target')->setBody(body: 'Public content')->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'))->setCommentable(commentable: 'disabled' !== $kind);
        $this->em->persist($proposal);
        $this->em->flush();
        $id = $proposal->getId();
        $this->setFeature(feature: 'moderation_comment', enabled: true);
        $targetId = GlobalId::toGlobalId(type: 'Proposal', id: 'missing' === $kind ? 'missing' : $id);
        $result = $this->graphql(query: 'mutation($input: AddCommentInput!) { addComment(input: $input) { userErrors { message } commentEdge { node { id } } } }', variables: ['input' => ['commentableId' => $targetId, 'body' => 'An anonymous comment', 'authorName' => 'Anonymous author', 'authorEmail' => 'author@gmail.com']])['addComment'];
        self::assertSame(null === $error ? [] : [['message' => $error]], $result['userErrors']);
        $this->em->clear();
        $comments = $this->em->getRepository(ProposalComment::class)->findBy(criteria: ['proposal' => $id]);
        self::assertCount(null === $error ? 1 : 0, $comments);
        if (null === $error) {
            self::assertSame('An anonymous comment', $comments[0]->getBody());
            self::assertNull($comments[0]->getAuthor());
            self::assertNotEmpty($comments[0]->getConfirmationToken());
            self::assertSame(GlobalId::toGlobalId(type: 'Comment', id: $comments[0]->getId()), $result['commentEdge']['node']['id']);
        } else {
            self::assertNull($result['commentEdge']);
            self::assertSame([], $this->messages);
        }
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function commentStates(): iterable
    {
        yield 'accepted anonymous comment' => ['open', null];

        yield 'missing target' => ['missing', 'Commentable not found.'];

        yield 'comments disabled' => ['disabled', "Can't add a comment to a not commentable."];

        yield 'new comments closed' => ['closed', "Comment's are not longer accepted"];
    }

    public function testPublicCannotCommentOnAProposalAwaitingPriorModeration(): void
    {
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $form->setCommentable(true);
        $step = $form->getStep();
        self::assertNotNull($step);
        $step->setIsProposalModerationEnabled(true);
        $proposal = (new Proposal())
            ->setProposalForm(proposalForm: $form)
            ->setAuthor(author: $this->account())
            ->setTitle(title: 'Pending moderation target')
            ->setBody(body: 'Private pending content')
            ->setDraft(draft: false)
            ->setCommentable(commentable: true)
        ;
        $this->em->persist($proposal);
        $this->em->flush();
        $proposalId = $proposal->getId();
        $this->em->clear();
        $proposal = $this->em->getRepository(Proposal::class)->find(id: $proposalId);
        self::assertInstanceOf(Proposal::class, $proposal);
        self::assertTrue($proposal->requiresPriorModeration());
        self::assertFalse($proposal->isPublished());

        $result = $this->graphql(
            query: 'mutation($input: AddCommentInput!) { addComment(input: $input) { userErrors { message } commentEdge { node { id } } } }',
            variables: [
                'input' => [
                    'commentableId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposalId),
                    'body' => 'Public comment must not be created',
                    'authorName' => 'Anonymous author',
                    'authorEmail' => 'author@gmail.com',
                ],
            ]
        )['addComment'];

        self::assertSame([['message' => AddCommentMutation::ERROR_NOT_FOUND_COMMENTABLE]], $result['userErrors']);
        self::assertNull($result['commentEdge']);
        self::assertCount(0, $this->em->getRepository(ProposalComment::class)->findBy(criteria: ['proposal' => $proposalId]));
    }

    /** @dataProvider authenticatedCommenters */
    public function testAuthenticatedCommentsKeepTheirAuthorAndModerationStatus(string $role, bool $moderated, string $status): void
    {
        $viewer = $this->account()->addRole(role: $role);
        $viewerId = $viewer->getId();
        $form = $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []);
        $form->setCommentable(true);
        $proposal = (new Proposal())->setProposalForm(proposalForm: $form)->setAuthor(author: $this->account())->setTitle(title: 'Authenticated comment target')->setBody(body: 'Public content')->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'))->setCommentable(commentable: true);
        $this->em->persist($proposal);
        $this->em->flush();
        $proposalId = $proposal->getId();
        $this->setFeature(feature: 'moderation_comment', enabled: $moderated);
        $this->login(email: $viewer->getEmail());

        $result = $this->graphql(query: 'mutation($input: AddCommentInput!) { addComment(input: $input) { userErrors { message } commentEdge { node { id } } } }', variables: ['input' => ['commentableId' => GlobalId::toGlobalId(type: 'Proposal', id: $proposalId), 'body' => 'An authenticated comment']])['addComment'];

        self::assertSame([], $result['userErrors']);
        $this->em->clear();
        $comments = $this->em->getRepository(ProposalComment::class)->findBy(criteria: ['proposal' => $proposalId]);
        self::assertCount(1, $comments);
        self::assertSame('An authenticated comment', $comments[0]->getBody());
        self::assertSame($viewerId, $comments[0]->getAuthor()->getId());
        self::assertSame($status, $comments[0]->getModerationStatus());
        self::assertNull($comments[0]->getConfirmationToken());
        self::assertSame(GlobalId::toGlobalId(type: 'Comment', id: $comments[0]->getId()), $result['commentEdge']['node']['id']);
    }

    /** @return iterable<string, array{string, bool, string}> */
    public static function authenticatedCommenters(): iterable
    {
        yield 'ordinary account without moderation' => ['ROLE_USER', false, 'APPROVED'];

        yield 'ordinary account awaiting moderation' => ['ROLE_USER', true, 'PENDING'];

        yield 'administrator bypasses moderation' => ['ROLE_ADMIN', true, 'APPROVED'];
    }
}
