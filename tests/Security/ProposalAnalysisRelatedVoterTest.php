<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalDecision;
use Capco\AppBundle\Entity\ProposalDecisionMaker;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalSupervisor;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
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
class ProposalAnalysisRelatedVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCannotUseAnalysisActions(): void
    {
        $token = $this->token(user: 'anon.');
        $voter = new ProposalAnalysisRelatedVoter();
        $proposal = (new Proposal());
        foreach ([ProposalAnalysisRelatedVoter::ANALYSE, ProposalAnalysisRelatedVoter::EVALUATE, ProposalAnalysisRelatedVoter::VIEW, ProposalAnalysisRelatedVoter::REVISE, ProposalAnalysisRelatedVoter::DECIDE, ProposalAnalysisRelatedVoter::ASSIGN_SUPERVISOR, ProposalAnalysisRelatedVoter::ASSIGN_ANALYST, ProposalAnalysisRelatedVoter::ASSIGN_DECISION_MAKER] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $proposal, attributes: [$attribute]));
        }
    }

    public function testProposalAwaitingEmailConfirmationCannotUseAnyAnalysisAction(): void
    {
        $admin = new User();
        $admin->addRole(role: 'ROLE_ADMIN');
        $proposal = (new Proposal())
            ->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: 'confirmation-token'))
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $this->attachProposalToProject(proposal: $proposal, project: new Project());
        $proposal->addAnalysts(analysts: [$admin]);
        $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $admin));
        $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $admin));

        self::assertTrue($proposal->isAwaitingEmailConfirmationForPriorModeration());
        self::assertFalse($proposal->isPendingPriorModerationDecision());
        $voter = new ProposalAnalysisRelatedVoter();
        foreach ([
            ProposalAnalysisRelatedVoter::ANALYSE,
            ProposalAnalysisRelatedVoter::EVALUATE,
            ProposalAnalysisRelatedVoter::VIEW,
            ProposalAnalysisRelatedVoter::REVISE,
            ProposalAnalysisRelatedVoter::DECIDE,
            ProposalAnalysisRelatedVoter::ASSIGN_SUPERVISOR,
            ProposalAnalysisRelatedVoter::ASSIGN_ANALYST,
            ProposalAnalysisRelatedVoter::ASSIGN_DECISION_MAKER,
        ] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $admin), subject: $proposal, attributes: [$attribute]));
        }
    }

    public function testPendingPriorModerationAllowsOnlyAdministratorsToRequestRevision(): void
    {
        $admin = new User();
        $admin->addRole(role: 'ROLE_ADMIN');
        $superAdmin = new User();
        $superAdmin->addRole(role: 'ROLE_SUPER_ADMIN');
        $owner = new User();
        $project = new Project();
        $project->setOwner(owner: $owner);
        $proposal = (new Proposal())->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: null))->setRequiresPriorModeration(requiresPriorModeration: true);
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        $proposal->addAnalysts(analysts: [$owner]);
        $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $owner));
        $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $owner));

        self::assertTrue($proposal->isPendingPriorModerationDecision());
        self::assertFalse($proposal->isAwaitingEmailConfirmationForPriorModeration());
        $voter = new ProposalAnalysisRelatedVoter();
        foreach ([$admin, $superAdmin] as $viewer) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $viewer), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::REVISE]));
            foreach ([
                ProposalAnalysisRelatedVoter::ANALYSE,
                ProposalAnalysisRelatedVoter::EVALUATE,
                ProposalAnalysisRelatedVoter::VIEW,
                ProposalAnalysisRelatedVoter::DECIDE,
                ProposalAnalysisRelatedVoter::ASSIGN_SUPERVISOR,
                ProposalAnalysisRelatedVoter::ASSIGN_ANALYST,
                ProposalAnalysisRelatedVoter::ASSIGN_DECISION_MAKER,
            ] as $attribute) {
                self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $proposal, attributes: [$attribute]));
            }
        }
        foreach ([$owner, new User()] as $viewer) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $viewer), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::REVISE]));
        }
    }

    public function testArchivedUnpublishedProposalCannotBeRevisedByAdministrator(): void
    {
        $admin = (new User())->addRole(role: 'ROLE_ADMIN');
        $proposal = (new Proposal())
            ->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: null))
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setIsArchived(isArchived: true)
        ;
        $this->attachProposalToProject(proposal: $proposal, project: new Project());

        self::assertTrue($proposal->isArchived());
        self::assertTrue($proposal->isWaitingForPriorModeration());
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ProposalAnalysisRelatedVoter())->vote(token: $this->token(user: $admin), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::REVISE]));
    }

    public function testOrganizationMemberCannotRequestRevisionWhileProposalIsPendingModeration(): void
    {
        $member = new User();
        $organization = new Organization();
        $membership = (new OrganizationMember())->setRole(role: OrganizationMemberRoleType::ADMIN)->setUser(user: $member)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $project = (new Project())->setOwner(owner: $organization);
        $proposal = (new Proposal())->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: null))->setRequiresPriorModeration(requiresPriorModeration: true);
        $this->attachProposalToProject(proposal: $proposal, project: $project);

        self::assertTrue($proposal->isPendingPriorModerationDecision());
        self::assertSame(VoterInterface::ACCESS_DENIED, (new ProposalAnalysisRelatedVoter())->vote(token: $this->token(user: $member), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::REVISE]));
    }

    public function testAdministratorsAndProjectOwnersCanViewAndRevise(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $proposal = (new Proposal());
        $this->attachProposalToProject(proposal: $proposal, project: new Project());
        $voter = new ProposalAnalysisRelatedVoter();
        foreach ([ProposalAnalysisRelatedVoter::VIEW, ProposalAnalysisRelatedVoter::REVISE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $admin), subject: $proposal, attributes: [$attribute]));
        }

        $owner = (new User());

        $project = (new Project());
        $project->setOwner(owner: $owner);
        $ownedProposal = (new Proposal());
        $this->attachProposalToProject(proposal: $ownedProposal, project: $project);
        foreach ([ProposalAnalysisRelatedVoter::VIEW, ProposalAnalysisRelatedVoter::REVISE] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $owner), subject: $ownedProposal, attributes: [$attribute]));
        }
    }

    /** @dataProvider assignments */
    public function testDecisionMakerSupervisorAndAnalystCanViewAndReviseTheirAssignment(string $role, int $expected): void
    {
        $user = new User();
        $proposal = new Proposal();
        $this->attachProposalToProject(proposal: $proposal, project: new Project());
        if ('decisionMaker' === $role) {
            $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $user));
        } elseif ('supervisor' === $role) {
            $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $user));
        } elseif ('analyst' === $role) {
            $proposal->addAnalysts(analysts: [$user]);
        }
        $voter = new ProposalAnalysisRelatedVoter();

        foreach ([ProposalAnalysisRelatedVoter::VIEW, ProposalAnalysisRelatedVoter::REVISE] as $attribute) {
            self::assertSame($expected, $voter->vote(token: $this->token(user: $user), subject: $proposal, attributes: [$attribute]));
        }
    }

    /** @return iterable<string, array{string, int}> */
    public static function assignments(): iterable
    {
        yield 'assigned decision maker' => ['decisionMaker', VoterInterface::ACCESS_GRANTED];

        yield 'assigned supervisor' => ['supervisor', VoterInterface::ACCESS_GRANTED];

        yield 'assigned analyst' => ['analyst', VoterInterface::ACCESS_GRANTED];

        yield 'unassigned viewer' => ['none', VoterInterface::ACCESS_DENIED];
    }

    public function testOnlyAssignedAnalystsCanAnalyseAndOnlyDecisionMakersCanDecide(): void
    {
        $user = (new User());
        $proposal = (new Proposal());
        $proposal->addAnalysts(analysts: [$user]);
        $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $user));
        $voter = new ProposalAnalysisRelatedVoter();
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::ANALYSE]));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::DECIDE]));
        $other = (new User());
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $other), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::ANALYSE]));
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $other), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::DECIDE]));
    }

    /** @dataProvider evaluationRights */
    public function testOnlyAssignedSupervisorCanEvaluateAnUndecidedProposal(bool $assigned, string $state, int $expected): void
    {
        $viewer = new User();
        $proposal = new Proposal();
        $proposal->setDecision(decision: (new ProposalDecision(proposal: $proposal))->setState(state: $state));
        $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $assigned ? $viewer : new User()));

        self::assertSame($expected, (new ProposalAnalysisRelatedVoter())->vote(token: $this->token(user: $viewer), subject: $proposal, attributes: [ProposalAnalysisRelatedVoter::EVALUATE]));
    }

    /** @return iterable<string, array{bool, string, int}> */
    public static function evaluationRights(): iterable
    {
        yield 'assigned supervisor with pending decision' => [true, ProposalStatementState::IN_PROGRESS, VoterInterface::ACCESS_GRANTED];

        yield 'unassigned viewer with pending decision' => [false, ProposalStatementState::IN_PROGRESS, VoterInterface::ACCESS_DENIED];

        yield 'assigned supervisor with completed decision' => [true, ProposalStatementState::DONE, VoterInterface::ACCESS_DENIED];
    }

    /**
     * @dataProvider assignmentRights
     *
     * @param list<int> $expected
     */
    public function testAssignmentRightsFollowProjectAndAssignedRoles(string $role, array $expected): void
    {
        $viewer = new User();
        $project = new Project();
        $proposal = new Proposal();
        $this->attachProposalToProject(proposal: $proposal, project: $project);
        if ('admin' === $role) {
            $viewer->addRole(role: 'ROLE_ADMIN');
        } elseif ('owner' === $role) {
            $viewer->addRole(role: 'ROLE_PROJECT_ADMIN');
            $project->setOwner(owner: $viewer);
        } elseif ('decisionMaker' === $role) {
            $proposal->setProposalDecisionMaker(proposalDecisionMaker: new ProposalDecisionMaker(proposal: $proposal, decisionMaker: $viewer));
        } elseif ('supervisor' === $role) {
            $proposal->setSupervisor(proposalSupervisor: new ProposalSupervisor(proposal: $proposal, supervisor: $viewer));
        } elseif ('analyst' === $role) {
            $proposal->addAnalysts(analysts: [$viewer]);
        }
        $voter = new ProposalAnalysisRelatedVoter();
        foreach ([ProposalAnalysisRelatedVoter::ASSIGN_SUPERVISOR, ProposalAnalysisRelatedVoter::ASSIGN_ANALYST, ProposalAnalysisRelatedVoter::ASSIGN_DECISION_MAKER] as $index => $attribute) {
            self::assertSame($expected[$index], $voter->vote(token: $this->token(user: $viewer), subject: $proposal, attributes: [$attribute]), $attribute);
        }
    }

    /** @return iterable<string, array{string, list<int>}> */
    public static function assignmentRights(): iterable
    {
        yield 'global administrator' => ['admin', [VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_GRANTED]];

        yield 'project owner' => ['owner', [VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_GRANTED]];

        yield 'assigned decision maker' => ['decisionMaker', [VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_DENIED]];

        yield 'assigned supervisor' => ['supervisor', [VoterInterface::ACCESS_DENIED, VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_DENIED]];

        yield 'assigned analyst' => ['analyst', [VoterInterface::ACCESS_DENIED, VoterInterface::ACCESS_GRANTED, VoterInterface::ACCESS_DENIED]];

        yield 'unassigned viewer' => ['none', [VoterInterface::ACCESS_DENIED, VoterInterface::ACCESS_DENIED, VoterInterface::ACCESS_DENIED]];
    }

    public function testItAbstainsForUnsupportedSubjectsAndAttributes(): void
    {
        $voter = new ProposalAnalysisRelatedVoter();
        $token = $this->token(user: new User());
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new ProposalForm(), attributes: [ProposalAnalysisRelatedVoter::VIEW]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new Proposal(), attributes: ['unknown']));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
