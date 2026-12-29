<?php

namespace Capco\Tests\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public access rules with real domain entities and explicit expected permissions.
 *
 * @covers \Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver
 */
class ProposalAccessResolverTest extends TestCase
{
    /** @dataProvider provideAuthorRestrictions */
    public function testAuthorRestrictions(string $identity, bool $draft, bool $preventEdit, bool $preventDelete, bool $expectedEdit, bool $expectedDelete): void
    {
        $author = new User();
        $participant = new Participant();
        $proposal = $this->proposalWithRestrictions(draft: $draft, preventEdit: $preventEdit, preventDelete: $preventDelete);
        $proposal->setAuthor(author: $author);
        $proposal->setParticipant(participant: $participant);
        $proposal->setEmailToken(emailToken: 'email-token');
        $helper = $this->createStub(ParticipantHelper::class);
        $helper->method('getParticipantByToken')->willReturn($participant);
        $args = match ($identity) {
            'participant' => ['participantToken' => 'participant-token'],
            'email' => ['emailToken' => 'email-token'],
            default => [],
        };

        $access = (new ProposalAccessResolver(participantHelper: $helper))(proposal: $proposal, args: new Argument(rawArguments: $args), viewer: 'user' === $identity ? $author : null);

        self::assertSame(['canEdit' => $expectedEdit, 'canDelete' => $expectedDelete], $access);
    }

    /** @return iterable<string, array{string, bool, bool, bool, bool, bool}> */
    public function provideAuthorRestrictions(): iterable
    {
        $cases = [
            'published without restrictions' => [false, false, false, true, true],
            'published with edit restriction' => [false, true, false, false, true],
            'published with delete restriction' => [false, false, true, true, false],
            'published with both restrictions' => [false, true, true, false, false],
            'draft without restrictions' => [true, false, false, true, true],
            'draft with edit restriction' => [true, true, false, true, true],
            'draft with delete restriction' => [true, false, true, true, true],
            'draft with both restrictions' => [true, true, true, true, true],
        ];
        foreach (['user', 'participant', 'email'] as $identity) {
            foreach ($cases as $name => $case) {
                yield $identity . ' ' . $name => [$identity, $case[0], $case[1], $case[2], $case[3], $case[4]];
            }
        }
    }

    /** @dataProvider provideUnauthorizedIdentities */
    public function testUnauthorizedIdentityHasNoWriteAccess(string $identity): void
    {
        $proposal = $this->proposalWithRestrictions(draft: true, preventEdit: false, preventDelete: false);
        $proposal->setAuthor(author: new User());
        $proposal->setParticipant(participant: new Participant());
        $proposal->setEmailToken(emailToken: 'email-token');
        $helper = $this->createStub(ParticipantHelper::class);
        if ('invalid-participant' === $identity) {
            $helper->method('getParticipantByToken')->willThrowException(new ParticipantNotFoundException());
        } else {
            $helper->method('getParticipantByToken')->willReturn(new Participant());
        }
        $args = match ($identity) {
            'invalid-participant', 'other-participant' => ['participantToken' => 'wrong-token'],
            'invalid-email' => ['emailToken' => 'wrong-token'],
            default => [],
        };
        $viewer = 'other-user' === $identity ? new User() : null;

        self::assertSame(['canEdit' => false, 'canDelete' => false], (new ProposalAccessResolver(participantHelper: $helper))(proposal: $proposal, args: new Argument(rawArguments: $args), viewer: $viewer));
    }

    /** @return iterable<string, array{string}> */
    public function provideUnauthorizedIdentities(): iterable
    {
        foreach (['anonymous', 'other-user', 'invalid-participant', 'other-participant', 'invalid-email'] as $identity) {
            yield $identity => [$identity];
        }
    }

    public function testAdminAuthorCanStillEditAfterClosureWithoutGainingDeletion(): void
    {
        $admin = (new User())->addRole(role: 'ROLE_ADMIN');
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: false, preventDelete: false);
        $proposal->setAuthor(author: $admin);
        $resolver = new ProposalAccessResolver(participantHelper: $this->createStub(ParticipantHelper::class));
        $args = new Argument(rawArguments: []);

        self::assertSame(['canEdit' => true, 'canDelete' => true], $resolver(proposal: $proposal, args: $args, viewer: $admin));

        $proposal->getStep()->setEndAt(endAt: new \DateTime(datetime: '-1 hour'));
        $proposal->addRevision(revision: (new ProposalRevision())->setExpiresAt(expiresAt: new \DateTime(datetime: '-1 day')));

        self::assertSame(['canEdit' => true, 'canDelete' => false], $resolver(proposal: $proposal, args: $args, viewer: $admin));
    }

    /** @dataProvider provideAdministrativeAccess */
    public function testAdministrativeAccess(string $role, bool $expectedEdit, bool $expectedDelete): void
    {
        $viewer = new User();
        if ('super-admin' === $role) {
            $viewer->addRole(role: 'ROLE_SUPER_ADMIN');
        } elseif (str_starts_with(haystack: $role, needle: 'admin')) {
            $viewer->addRole(role: 'ROLE_ADMIN');
        }
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: true, preventDelete: true);
        $proposal->setAuthor(author: 'admin-author' === $role ? $viewer : new User());
        if ('organization-owner' === $role) {
            $organization = new Organization();
            (new OrganizationMember())->setOrganization(organization: $organization)->setUser(user: $viewer);
            $form = new ProposalForm();
            $form->setOwner(owner: $organization);
            $proposal->setProposalForm(proposalForm: $form);
        }
        $helper = $this->createStub(ParticipantHelper::class);

        self::assertSame(['canEdit' => $expectedEdit, 'canDelete' => $expectedDelete], (new ProposalAccessResolver(participantHelper: $helper))(proposal: $proposal, args: new Argument(rawArguments: []), viewer: $viewer));
    }

    /** @return iterable<string, array{string, bool, bool}> */
    public function provideAdministrativeAccess(): iterable
    {
        yield 'super-admin' => ['super-admin', true, true];

        yield 'admin editing another author' => ['admin', true, false];

        yield 'admin editing own proposal' => ['admin-author', true, false];

        yield 'organization owner' => ['organization-owner', true, false];
    }

    /**
     * @dataProvider providePendingModerationDeletionRestrictions
     */
    public function testPendingModerationAuthorRespectsDeletionRestriction(string $identity, bool $preventDelete): void
    {
        $author = new User();
        $participant = new Participant();
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: true, preventDelete: $preventDelete);
        $proposal->setRequiresPriorModeration(requiresPriorModeration: true);
        $proposal->setAuthor(author: $author);
        $proposal->setParticipant(participant: $participant);
        $proposal->setEmailToken(emailToken: 'email-token');

        $helper = $this->createStub(ParticipantHelper::class);
        $helper->method('getParticipantByToken')->willReturn($participant);
        $args = match ($identity) {
            'participant' => ['participantToken' => 'participant-token'],
            'email' => ['emailToken' => 'email-token'],
            default => [],
        };

        $viewer = 'user' === $identity ? $author : null;

        self::assertSame(
            ['canEdit' => true, 'canDelete' => !$preventDelete],
            (new ProposalAccessResolver(participantHelper: $helper))(proposal: $proposal, args: new Argument(rawArguments: $args), viewer: $viewer)
        );
    }

    /** @return iterable<string, array{string, bool}> */
    public function providePendingModerationDeletionRestrictions(): iterable
    {
        foreach (['user', 'participant', 'email'] as $identity) {
            foreach ([true, false] as $preventDelete) {
                yield $identity . ($preventDelete ? ' deletion disabled' : ' deletion enabled') => [$identity, $preventDelete];
            }
        }
    }

    public function testPendingModerationWithoutStepCannotBeDeleted(): void
    {
        $author = new User();
        $proposal = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setRequiresPriorModeration(requiresPriorModeration: true)->setAuthor(author: $author);
        $access = (new ProposalAccessResolver(participantHelper: $this->createStub(ParticipantHelper::class)))(proposal: $proposal, args: new Argument(rawArguments: []), viewer: $author);

        self::assertSame(['canEdit' => true, 'canDelete' => false], $access);
    }

    /**
     * @dataProvider providePendingModerationAuthorIdentities
     */
    public function testAuthorCannotEditPublishedModeratedProposalEvenWhenStepAllowsEdition(string $identity): void
    {
        $author = new User();
        $participant = new Participant();
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: false, preventDelete: false);
        $proposal->setRequiresPriorModeration(requiresPriorModeration: true);
        $proposal->setPublishedAt(publishedAt: new \DateTime());
        $proposal->setAuthor(author: $author);
        $proposal->setParticipant(participant: $participant);
        $proposal->setEmailToken(emailToken: 'email-token');

        $helper = $this->createStub(ParticipantHelper::class);
        $helper->method('getParticipantByToken')->willReturn($participant);
        $args = match ($identity) {
            'participant' => ['participantToken' => 'participant-token'],
            'email' => ['emailToken' => 'email-token'],
            default => [],
        };

        self::assertSame(
            ['canEdit' => false, 'canDelete' => true],
            (new ProposalAccessResolver(participantHelper: $helper))(proposal: $proposal, args: new Argument(rawArguments: $args), viewer: 'user' === $identity ? $author : null)
        );
    }

    /** @return iterable<string, array{string}> */
    public function providePendingModerationAuthorIdentities(): iterable
    {
        yield 'authenticated author' => ['user'];

        yield 'anonymous participant token author' => ['participant'];

        yield 'anonymous email token author' => ['email'];
    }

    public function testNonModeratedPublishedProposalKeepsStepAuthorPermissions(): void
    {
        $author = new User();
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: false, preventDelete: false);
        $proposal->setPublishedAt(publishedAt: new \DateTime());
        $proposal->setAuthor(author: $author);

        self::assertSame(
            ['canEdit' => true, 'canDelete' => true],
            (new ProposalAccessResolver(participantHelper: $this->createStub(ParticipantHelper::class)))(proposal: $proposal, args: new Argument(rawArguments: []), viewer: $author)
        );
    }

    /**
     * @dataProvider provideAuthorIdentitiesAndDraftStatuses
     */
    public function testClosedStepDeniesAuthorAccess(string $identity, bool $draft): void
    {
        $author = new User();
        $participant = new Participant();
        $proposal = $this->proposalWithRestrictions(draft: $draft, preventEdit: false, preventDelete: false);
        $proposal->getStep()->setStartAt(startAt: new \DateTime(datetime: '-2 days'));
        $proposal->getStep()->setEndAt(endAt: new \DateTime(datetime: '-1 day'));
        $proposal->setAuthor(author: $author);
        $proposal->setParticipant(participant: $participant);
        $proposal->setEmailToken(emailToken: 'email-token');

        $helper = $this->createStub(ParticipantHelper::class);
        $helper->method('getParticipantByToken')->willReturn($participant);
        $args = match ($identity) {
            'participant' => ['participantToken' => 'participant-token'],
            'email' => ['emailToken' => 'email-token'],
            default => [],
        };

        self::assertSame(
            ['canEdit' => false, 'canDelete' => false],
            (new ProposalAccessResolver(participantHelper: $helper))(
                proposal: $proposal,
                args: new Argument(rawArguments: $args),
                viewer: 'user' === $identity ? $author : null,
            )
        );
    }

    /** @return iterable<string, array{string, bool}> */
    public function provideAuthorIdentitiesAndDraftStatuses(): iterable
    {
        foreach (['user', 'participant', 'email'] as $identity) {
            yield $identity . ' published proposal' => [$identity, false];

            yield $identity . ' draft proposal' => [$identity, true];
        }
    }

    /**
     * @dataProvider provideRevisionDeadlines
     *
     * @param list<string> $deadlines
     */
    public function testRevisionDeadlinesRespectAuthorPermissions(array $deadlines, bool $canEdit): void
    {
        $author = new User();
        $proposal = $this->proposalWithRestrictions(draft: false, preventEdit: false, preventDelete: false);
        $proposal->setAuthor(author: $author);
        foreach ($deadlines as $deadline) {
            $proposal->addRevision(revision: (new ProposalRevision())->setExpiresAt(expiresAt: new \DateTime(datetime: $deadline)));
        }
        $resolver = new ProposalAccessResolver(participantHelper: $this->createStub(ParticipantHelper::class));
        $args = new Argument(rawArguments: []);

        self::assertSame(['canEdit' => $canEdit, 'canDelete' => true], $resolver(proposal: $proposal, args: $args, viewer: $author));

        $proposal->getStep()->setEndAt(endAt: new \DateTime(datetime: '-1 hour'));

        self::assertSame(['canEdit' => $canEdit, 'canDelete' => false], $resolver(proposal: $proposal, args: $args, viewer: $author));
    }

    /** @return iterable<string, array{list<string>, bool}> */
    public function provideRevisionDeadlines(): iterable
    {
        yield 'active revision' => [['+1 day'], true];

        yield 'expired revision' => [['-1 day'], false];

        yield 'active revision alongside an expired one' => [['-1 day', '+1 day'], true];
    }

    private function proposalWithRestrictions(bool $draft, bool $preventEdit, bool $preventDelete): Proposal
    {
        $step = new CollectStep();
        $step->setStartAt(startAt: new \DateTime(datetime: '-1 day'));
        $step->setEndAt(endAt: new \DateTime(datetime: '+1 day'));
        $step->setPreventProposalEdit(preventProposalEdit: $preventEdit);
        $step->setPreventProposalDelete(preventProposalDelete: $preventDelete);
        $proposal = new Proposal();
        $proposal->setProposalForm(proposalForm: (new ProposalForm())->setStep(step: $step));
        $proposal->setDraft(draft: $draft);

        return $proposal;
    }
}
