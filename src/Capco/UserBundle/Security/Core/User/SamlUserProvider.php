<?php

namespace Capco\UserBundle\Security\Core\User;

use Capco\AppBundle\GraphQL\Mutation\GroupMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class SamlUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly GroupMutation $groupMutation
    ) {}

    public function loadUserByUsername($id)
    {
        $user = $this->userRepository->findOneBy(['samlId' => $id]);

        if (null === $user) {
            $user = $this->userRepository->findOneByCanonicalEmail($id);

            if (null !== $user) {
                $user->setSamlId($id);
            } else {
                $user = new User();
                $user->setSamlId($id);
                $user->setUsername($id);
                $email = $id;

                // If the id is not a valid email, we create a fake one...
                if (false === filter_var($email, \FILTER_SANITIZE_EMAIL)) {
                    $email = preg_replace('/\s+/', '', (string) $id) . '@fake-email-cap-collectif.com';
                }

                $user->setEmail($email);
                $user->setPlainPassword(substr(str_shuffle(md5(microtime())), 0, 15));
                $user->setEnabled(true);
            }
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }

        $this->groupMutation->createAndAddUserInGroup($user, 'SAML');

        return $user;
    }

    public function refreshUser(UserInterface $user)
    {
        if ($user instanceof User) {
            return $this->userRepository->findOneBy(['samlId' => $user->getSamlId()]);
        }

        return null;
    }

    public function supportsClass($class): bool
    {
        return User::class === $class;
    }
}
