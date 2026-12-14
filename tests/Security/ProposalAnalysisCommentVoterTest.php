<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAnalysisComment;
use Capco\AppBundle\Entity\ProposalDecisionMaker;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\AppBundle\Security\ProposalAnalysisCommentVoter;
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
class ProposalAnalysisCommentVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCannotCreateAnalysisComment(): void
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn('anon.');

        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            (new ProposalAnalysisCommentVoter())->vote(token: $token, subject: new ProposalAnalysisComment(), attributes: [ProposalAnalysisCommentVoter::CREATE])
        );
    }

    /** @dataProvider concernedViewers */
    public function testOnlyViewersConcernedByTheAnalysisCanCreateAComment(string $role, int $expected): void
    {
        $viewer = (new User())->setId(id: 'viewer-id');
        $other = (new User())->setId(id: 'other-user-id');
        $analysis = (new ProposalAnalysis());
        $proposal = new Proposal();
        $analysis->setProposal(proposal: $proposal);
        $analysis->setUpdatedBy(updatedBy: 'analyst' === $role ? $viewer : $other);
        if ('supervisor' === $role) {
            $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $viewer));
        } elseif ('decision maker' === $role) {
            $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $viewer));
        } elseif ('assigned without analysis' === $role) {
            $proposal->addAnalysts(analysts: [$viewer]);
        }
        $comment = (new ProposalAnalysisComment());
        $comment->setProposalAnalysis(proposalAnalysis: $analysis);
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($viewer);

        self::assertSame(
            $expected,
            (new ProposalAnalysisCommentVoter())->vote(token: $token, subject: $comment, attributes: [ProposalAnalysisCommentVoter::CREATE])
        );
    }

    /** @return iterable<string, array{string, int}> */
    public static function concernedViewers(): iterable
    {
        yield 'analyst who wrote the analysis' => ['analyst', VoterInterface::ACCESS_GRANTED];

        yield 'assigned supervisor' => ['supervisor', VoterInterface::ACCESS_GRANTED];

        yield 'assigned decision maker' => ['decision maker', VoterInterface::ACCESS_GRANTED];

        yield 'unrelated account' => ['other', VoterInterface::ACCESS_DENIED];

        yield 'analyst assigned without writing this analysis' => ['assigned without analysis', VoterInterface::ACCESS_DENIED];
    }
}
