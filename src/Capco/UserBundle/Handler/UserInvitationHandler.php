<?php

namespace Capco\UserBundle\Handler;

use Capco\AppBundle\Entity\UserGroup;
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
    public function __construct(
        private readonly UserInviteRepository $userInviteRepository,
        private readonly PendingOrganizationInvitationRepository $organizationInvitationRepository,
        private readonly Manager $manager,
        private readonly EntityManagerInterface $em,
        private readonly SendInBluePublisher $sendInBluePublisher,
        private readonly ContributionManager $contributionManager
    ) {}

    public function handleUserOrganizationInvite(User $user): void
    {
        if (!$user->getEmail() || $this->organizationInvitationRepository->countByEmail(email: $user->getEmail()) < 1) {
            return;
        }

        $this->contributionManager->confirmAndPublish(contributor: $user, confirm: static fn (User $confirmedUser) => $confirmedUser->confirmAccount());
        $this->contributionManager->publishContributions(contributor: $user);
        if ($user->isConsentInternalCommunication()) {
            $this->sendInBluePublisher->pushToSendinblue(method: 'addEmailToSendInBlue', args: ['email' => $user->getEmail()]);
        }
    }

    public function handleUserInvite(User $user): void
    {
        $email = $user->getEmail();
        if (!$email) {
            return;
        }
        $invitation = $this->userInviteRepository->findOneByEmailAndNotExpired(email: $email);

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
