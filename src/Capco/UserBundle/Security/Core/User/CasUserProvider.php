<?php

namespace Capco\UserBundle\Security\Core\User;

use Capco\AppBundle\Exception\CasAuthenticationException;
use Capco\AppBundle\GraphQL\Mutation\GroupMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Service\CapebUserFilter;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

class CasUserProvider implements UserProviderInterface
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly GroupMutation $groupMutation,
        private readonly CapebUserFilter $capebUserFilter,
        private readonly SsoUsernameGenerator $usernameGenerator,
        private readonly LoggerInterface $logger,
        private readonly string $instanceName
    ) {}

    /**
     * @param string $casId
     */
    public function loadUserByUsername($casId): UserInterface
    {
        $user = $this->userRepository->findOneBy(criteria: ['casId' => $casId]);

        if (!$user) {
            $username = match ($this->instanceName) {
                'univ-lille' => $this->usernameGenerator->random(),
                default => $casId,
            };

            $user = new User();
            $user->setCasId(casId: $casId);
            $user->setUsername(username: $username);

            // capcapeb custom code
            if ('capcapeb' === $this->instanceName) {
                $userType = $this->capebUserFilter->getUserType(username: $casId);

                if (null === $userType) {
                    $this->logger->error(message: 'Access denied for ' . $casId . ' as invalidate cas user');

                    throw new CasAuthenticationException(errorCas: 'Vous n\'êtes pas autorisé à accéder à cet espace, désolé. Pour toute question, contactez votre administrateur réseau');
                }

                $user->setUserType(userType: $userType);
            }

            // We create a fake email because the CAS server does not provide any data except the login
            $fakeEmail = $casId . '@fake-email-cap-collectif.com';

            $user->setEmail(email: $fakeEmail);
            $user->setEnabled(enabled: true);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }

        $this->groupMutation->createAndAddUserInGroup(user: $user, groupName: 'CAS');

        return $user;
    }

    public function refreshUser(UserInterface $user): ?UserInterface
    {
        if ($user instanceof User) {
            return $this->userRepository->findOneBy(criteria: ['casId' => $user->getCasId()]);
        }

        return null;
    }

    /**
     * @param string $class
     */
    public function supportsClass($class): bool
    {
        return User::class === $class;
    }
}
