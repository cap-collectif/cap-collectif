<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\UserGroup;
use Capco\AppBundle\Repository\UserGroupRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;

class GroupService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserGroupRepository $userGroupRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param string[] $emails
     *
     * @return array{User[], string[], User[]}
     */
    public function addUsersToGroupFromEmail(array $emails, Group $group, bool $dryRun = false, bool $isNewGroup = false): array
    {
        if ([] === $emails) {
            return [[], [], []];
        }

        $emails = array_unique(array: $emails);

        $users = $this->userRepository->findBy(criteria: ['email' => $emails]);

        $userEmails = [];

        foreach ($users as $key => $user2) {
            $userEmails[$key] = $user2->getEmail();
        }
        $userIds = [];

        foreach ($users as $key => $user2) {
            $userIds[$key] = $user2->getId();
        }

        $notFoundEmails = array_values(array: array_diff($emails, $userEmails));

        $alreadyImportedUsersByIds = [];
        $alreadyImportedUsers = [];

        if (!$isNewGroup) {
            foreach ($this->userGroupRepository->findUsersByGroup(userIds: $userIds, groupId: $group->getId()) as $alreadyImportedUser) {
                $alreadyImportedUsersByIds[$alreadyImportedUser->getUser()->getId()] = $alreadyImportedUser->getUser();
                $alreadyImportedUsers[] = $alreadyImportedUser->getUser();
            }
        }

        $importedUsers = [];

        foreach ($users as $user) {
            if (\array_key_exists(key: $user->getId(), array: $alreadyImportedUsersByIds)) {
                continue;
            }

            if (!$dryRun) {
                $userGroup = new UserGroup();
                $userGroup->setUser(user: $user)->setGroup(group: $group);

                $this->entityManager->persist($userGroup);
            }

            $importedUsers[] = $user;
        }

        return [
            $importedUsers,
            $notFoundEmails,
            $alreadyImportedUsers,
        ];
    }

    /**
     * @param string[] $users
     *
     * @return Group[]
     */
    public function addUsersInGroupFromIds(array $users, Group $group): array
    {
        $transform = fn (string $userId) => GlobalId::fromGlobalId(globalId: $userId)['id'] ?? null;

        $mappedUsers = [];

        foreach ($users as $key => $userId) {
            $mappedUsers[$key] = $transform(userId: $userId);
        }

        $userIds = array_filter(array: $mappedUsers);

        $usersWithoutGroup = $this->userRepository->findUsersNotInGroup(userIds: $userIds, groupId: $group->getId());

        try {
            foreach ($usersWithoutGroup as $user) {
                $userGroup = new UserGroup();
                $userGroup->setUser(user: $user)->setGroup(group: $group);

                $this->entityManager->persist($userGroup);
            }

            return ['group' => $group];
        } catch (\Exception $e) {
            $this->logger->error(
                message: __METHOD__
                . ' addUsersInGroup: '
                . sprintf(
                    'Cannot add users in group with id "%g. Cause : %s"',
                    $group->getId(),
                    $e->getMessage()
                )
            );

            throw new UserError(message: 'Can\'t add users in group.');
        }
    }

    /**
     * @param string[] $userIds
     */
    public function deleteUsersInGroup(array $userIds, Group $group): void
    {
        if ([] === $userIds) {
            return;
        }

        $transform = fn (string $userId) => GlobalId::fromGlobalId(globalId: $userId)['id'] ?? null;

        $mappedUserIds = [];

        foreach ($userIds as $key => $userId2) {
            $mappedUserIds[$key] = $transform(userId: $userId2);
        }

        $userIds = array_filter(array: $mappedUserIds);

        /** @var UserGroup[] $usersInGroup */
        $usersInGroup = $this->userGroupRepository->findBy(criteria: [
            'user' => $userIds,
            'group' => $group->getId(),
        ]);

        $notUserInGroupIds = array_filter(array: $userIds, callback: function ($userId) use ($usersInGroup) {
            $userInGroupIds = [];

            foreach ($usersInGroup as $key => $userGroup) {
                $userInGroupIds[$key] = $userGroup->getUser()->getId();
            }

            return !\in_array(needle: $userId, haystack: $userInGroupIds);
        });

        if ([] !== $notUserInGroupIds) {
            $error = sprintf('Cannot find the users "%u" in group "%g"', implode(separator: ',', array: $notUserInGroupIds), $group->getId());

            $this->logger->error(message: __METHOD__ . ' deleteUserInGroup: ' . $error);

            throw new UserError(message: 'Can\'t delete these users in group.');
        }

        foreach ($usersInGroup as $userGroup) {
            $this->entityManager->remove($userGroup);
        }
    }
}
