<?php

namespace Capco\UserBundle\Security\Core\User;

use Capco\AppBundle\GraphQL\Mutation\GroupMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Handler\UserInvitationHandler;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class SamlUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly GroupMutation $groupMutation,
        private readonly UserInvitationHandler $userInvitationHandler,
        private readonly RequestStack $requestStack
    ) {}

    public function loadUserByUsername($id)
    {
        $invitationToken = $this->requestStack->getSession()->remove(name: UserInvitationHandler::SESSION_INVITATION_TOKEN);
        $user = $this->userRepository->findOneBy(criteria: ['samlId' => $id]);

        if (null === $user) {
            $user = $this->userRepository->findOneByCanonicalEmail(email: $id);

            if (null !== $user) {
                $user->setSamlId(samlId: $id);
            } else {
                $user = new User();
                $user->setSamlId(samlId: $id);
                $user->setUsername(username: $id);
                $email = $id;

                // If the id is not a valid email, we create a fake one...
                if (false === filter_var(value: $email, filter: \FILTER_SANITIZE_EMAIL)) {
                    $email = preg_replace(pattern: '/\s+/', replacement: '', subject: (string) $id) . '@fake-email-cap-collectif.com';
                }

                $user->setEmail(email: $email);
                $user->setPlainPassword(plainPassword: substr(string: str_shuffle(string: md5(string: microtime())), offset: 0, length: 15));
                $user->setEnabled(enabled: true);
                $this->userInvitationHandler->handleSsoInvitation(user: $user, token: \is_string(value: $invitationToken) ? $invitationToken : null);
            }
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }

        $this->groupMutation->createAndAddUserInGroup(user: $user, groupName: 'SAML');

        return $user;
    }

    public function refreshUser(UserInterface $user)
    {
        if ($user instanceof User) {
            return $this->userRepository->findOneBy(criteria: ['samlId' => $user->getSamlId()]);
        }

        return null;
    }

    public function supportsClass($class): bool
    {
        return User::class === $class;
    }
}
