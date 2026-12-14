<?php

namespace Capco\Tests\Security;

use Capco\AppBundle\DBAL\Enum\OrganizationMemberRoleType;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Security\QuestionnaireVoter;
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
class QuestionnaireVoterTest extends AuthorizationTestCase
{
    public function testAnonymousCannotPerformQuestionnaireActions(): void
    {
        $token = $this->token(user: 'anon.');
        $questionnaire = (new Questionnaire());
        $voter = new QuestionnaireVoter();
        foreach ([QuestionnaireVoter::CREATE, QuestionnaireVoter::VIEW, QuestionnaireVoter::EDIT, QuestionnaireVoter::DELETE, QuestionnaireVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $questionnaire, attributes: [$attribute]));
        }
    }

    public function testAdminCanPerformEveryQuestionnaireAction(): void
    {
        $admin = (new User());
        $admin->addRole(role: 'ROLE_ADMIN');
        $voter = new QuestionnaireVoter();
        foreach ([QuestionnaireVoter::CREATE, QuestionnaireVoter::VIEW, QuestionnaireVoter::EDIT, QuestionnaireVoter::DELETE, QuestionnaireVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $admin), subject: new Questionnaire(), attributes: [$attribute]));
        }
    }

    public function testProjectAdminCanManageOwnedQuestionnaireOnly(): void
    {
        $user = (new User());

        $user->addRole(role: 'ROLE_PROJECT_ADMIN');
        $voter = new QuestionnaireVoter();
        $owned = (new Questionnaire());
        $owned->setOwner(owner: $user);
        foreach ([QuestionnaireVoter::VIEW, QuestionnaireVoter::EDIT, QuestionnaireVoter::DELETE, QuestionnaireVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $this->token(user: $user), subject: $owned, attributes: [$attribute]));
        }
        $other = (new Questionnaire());
        $other->setOwner(owner: null);
        foreach ([QuestionnaireVoter::VIEW, QuestionnaireVoter::EDIT, QuestionnaireVoter::DELETE, QuestionnaireVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $this->token(user: $user), subject: $other, attributes: [$attribute]));
        }
    }

    public function testOrganizationMemberCanCreateViewEditAndExportButCannotDelete(): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: OrganizationMemberRoleType::USER);
        $user->addMemberOfOrganization(organizationMember: $membership);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $questionnaire = (new Questionnaire());
        $questionnaire->setOwner(owner: $organization);

        $token = $this->token(user: $user);
        $voter = new QuestionnaireVoter();
        foreach ([QuestionnaireVoter::CREATE, QuestionnaireVoter::VIEW, QuestionnaireVoter::EDIT, QuestionnaireVoter::EXPORT] as $attribute) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote(token: $token, subject: $questionnaire, attributes: [$attribute]));
        }
        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(token: $token, subject: $questionnaire, attributes: [QuestionnaireVoter::DELETE]));
    }

    /** @dataProvider organizationDeletionRoles */
    public function testOrganizationCreatorAndAdminCanDeleteQuestionnaire(string $role): void
    {
        $user = (new User());

        $membership = (new OrganizationMember());
        $membership->setRole(role: $role);
        $organization = (new Organization());
        $membership->setUser(user: $user)->setOrganization(organization: $organization);
        $organization->addMember(member: $membership);
        $questionnaire = (new Questionnaire());
        $questionnaire->setOwner(owner: $organization);
        $questionnaire->setCreator(creator: OrganizationMemberRoleType::USER === $role ? $user : new User());
        self::assertSame(VoterInterface::ACCESS_GRANTED, (new QuestionnaireVoter())->vote(token: $this->token(user: $user), subject: $questionnaire, attributes: [QuestionnaireVoter::DELETE]));
    }

    public function testItAbstainsForUnsupportedSubjectsAndAttributes(): void
    {
        $voter = new QuestionnaireVoter();
        $token = $this->token(user: new User());
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new Project(), attributes: [QuestionnaireVoter::DELETE]));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $voter->vote(token: $token, subject: new Questionnaire(), attributes: ['unknown']));
    }

    private function token(mixed $user): TokenInterface
    {
        $token = $this->createStub(TokenInterface::class);
        $token->method('getUser')->willReturn($user);

        return $token;
    }
}
