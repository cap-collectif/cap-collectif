<?php

namespace Capco\UserBundle\Handler;

use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\Mailer\SendInBlue\SendInBluePublisher;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\AppBundle\Repository\Organization\PendingOrganizationInvitationRepository;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class UserInvitationHandler
{
    public const SESSION_INVITATION_TOKEN = 'pending_user_invitation_token';

    public function __construct(
        private readonly UserInviteRepository $userInviteRepository,
        private readonly PendingOrganizationInvitationRepository $organizationInvitationRepository,
        private readonly Manager $manager,
        private readonly EntityManagerInterface $em,
        private readonly SendInBluePublisher $sendInBluePublisher,
        private readonly ContributionManager $contributionManager
    ) {}

    public function handleSsoInvitation(User $user, ?string $token): void
    {
        $email = $user->getEmail();
        if (!$token || !$email) {
            return;
        }

        $invitation = $this->userInviteRepository->findOneByTokenNotExpiredAndEmail(token: $token, email: $email);
        $organizationInvitation = $this->organizationInvitationRepository->findOneBy(criteria: ['token' => $token, 'email' => $email, 'user' => null]);
        if ($organizationInvitation && $organizationInvitation->hasExpired()) {
            $organizationInvitation = null;
        }
        $this->handleUserInvite(user: $user, invitation: $invitation);
        $this->handleUserOrganizationInvite(user: $user, invitation: $organizationInvitation);
    }

    public function handleUserOrganizationInvite(User $user, ?PendingOrganizationInvitation $invitation): void
    {
        if (!$invitation) {
            return;
        }

        $member = OrganizationMember::create(organization: $invitation->getOrganization(), user: $user, role: $invitation->getRole());
        $user->addMemberOfOrganization(organizationMember: $member);
        $this->em->remove($invitation);
        $this->contributionManager->confirmAndPublish(contributor: $user, confirm: static fn (User $confirmedUser) => $confirmedUser->confirmAccount());
        $this->contributionManager->publishContributions(contributor: $user);
        if ($user->isConsentInternalCommunication()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: ['email' => $user->getEmail()]);
        }
    }

    public function handleUserInvite(User $user, ?UserInvite $invitation): void
    {
        if (!$invitation) {
            return;
        }

        foreach ($invitation->getGroups() as $group) {
            $userGroup = (new UserGroup())->setGroup(group: $group)->setUser(user: $user);
            $this->em->persist($userGroup);
        }

        if (
            $this->manager->isActive(name: Manager::project_admin)
            && $invitation->isProjectAdmin()
        ) {
            $user->addRole(role: UserRole::ROLE_PROJECT_ADMIN);
        }
        if ($invitation->isAdmin()) {
            $user->addRole(role: UserRole::ROLE_ADMIN);
        }

        $this->contributionManager->confirmAndPublish(contributor: $user, confirm: static fn (User $confirmedUser) => $confirmedUser->confirmAccount());
        $this->contributionManager->publishContributions(contributor: $user);
        if ($user->isConsentInternalCommunication()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: ['email' => $user->getEmail()]);
        }
    }
}
