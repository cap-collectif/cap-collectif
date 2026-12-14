<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Form\GroupCreateType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\EmailingCampaignRepository;
use Capco\AppBundle\Repository\GroupRepository;
use Capco\AppBundle\Service\GroupService;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class GroupMutation implements MutationInterface
{
    use MutationTrait;

    final public const LAST_RESTRICTED_VIEWER_GROUP = 'LAST_RESTRICTED_VIEWER_GROUP';

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
        private readonly GroupRepository $groupRepository,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly EmailingCampaignRepository $emailingCampaignRepository,
        private readonly GroupService $groupService
    ) {}

    /**
     * @param string[] $emails
     *
     * @return array{group: Group, importedUsers: User[], notFoundEmails: string[], alreadyImportedUsers: User[]}
     */
    public function create(array $emails, bool $dryRun, string $title, ?string $description): array
    {
        $group = new Group();

        $form = $this->formFactory->create(type: GroupCreateType::class, data: $group);

        $form->submit(submittedData: ['title' => $title, 'description' => $description], clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' create: ' . (string) $form->getErrors(deep: true, flatten: false));

            throw new UserError(message: 'Can\'t create this group.');
        }

        if (!$dryRun) {
            $this->entityManager->persist($group);
        }

        [$importedUsers, $notFoundEmails, $alreadyImportedUsers] = $this->groupService->addUsersToGroupFromEmail(emails: $emails, group: $group, dryRun: $dryRun, isNewGroup: true);

        if (!$dryRun) {
            $this->entityManager->flush();
        }

        return [
            'group' => $group,
            'importedUsers' => $importedUsers,
            'notFoundEmails' => $notFoundEmails,
            'alreadyImportedUsers' => $alreadyImportedUsers,
        ];
    }

    /**
     * @param string[] $emails
     * @param string[] $toAddUserIds
     * @param string[] $toRemoveUserIds
     *
     * @return array{group: Group, importedUsers: User[], notFoundEmails: string[], alreadyImportedUsers: User[]}
     */
    public function update(
        string $groupId,
        array $emails,
        array $toAddUserIds,
        string $title,
        ?string $description,
        array $toRemoveUserIds,
        User $user
    ): array {
        $group = $this->globalIdResolver->resolve(uuidOrGlobalId: $groupId, userOrAnon: $user);

        if (!$group) {
            throw new UserError(message: sprintf('Unknown group with id "%d"', $groupId));
        }

        $form = $this->formFactory->create(type: GroupCreateType::class, data: $group);
        $form->submit(submittedData: ['title' => $title, 'description' => $description], clearMissing: false);

        if (!$form->isValid()) {
            $this->logger->error(message: __METHOD__ . ' update: ' . (string) $form->getErrors(deep: true, flatten: false));

            throw new UserError(message: 'Can\'t update this group.');
        }

        [$importedUsers, $notFoundEmails, $alreadyImportedUsers] = $this->groupService->addUsersToGroupFromEmail(emails: $emails, group: $group);

        if ([] !== $toAddUserIds) {
            $this->groupService->addUsersInGroupFromIds(users: $toAddUserIds, group: $group);
        }

        $this->groupService->deleteUsersInGroup(userIds: $toRemoveUserIds, group: $group);

        $this->entityManager->flush();

        return [
            'group' => $group,
            'importedUsers' => $importedUsers,
            'notFoundEmails' => $notFoundEmails,
            'alreadyImportedUsers' => $alreadyImportedUsers,
        ];
    }

    public function delete(string $groupId, User $user): array
    {
        /** @var ?Group $group */
        $group = $this->globalIdResolver->resolve(uuidOrGlobalId: $groupId, userOrAnon: $user);

        if (!$group) {
            throw new UserError(message: sprintf('Unknown group with id "%s"', $groupId));
        }
        $isGroupUsedInCampaign = $this->emailingCampaignRepository->countEmailingCampaignUsingGroup(
            group: $group
        );
        if (!$group->isDeletable() && !$isGroupUsedInCampaign) {
            throw new UserError(message: sprintf('This group can\'t be deleted because it\'s protected "%s"', $groupId));
        }
        if ($this->wouldLeaveCustomProjectsWithoutGroups(group: $group)) {
            return ['deletedGroupId' => null, 'errorCode' => self::LAST_RESTRICTED_VIEWER_GROUP];
        }

        try {
            $this->entityManager->remove($group);
            $this->entityManager->flush();
        } catch (\Exception $e) {
            $this->logger->error(message: __METHOD__ . ' delete: ' . $group->getId());
            $this->logger->error(message: __METHOD__ . ' : ' . $e->getMessage());

            throw new UserError(message: 'Can\'t delete this group.');
        }

        return ['deletedGroupId' => $groupId, 'errorCode' => null];
    }

    /**
     * @return array{group: Group}
     */
    public function deleteUserInGroup(string $userId, string $groupId, mixed $viewer): array
    {
        $group = $this->globalIdResolver->resolve(uuidOrGlobalId: $groupId, userOrAnon: $viewer);

        $this->groupService->deleteUsersInGroup(userIds: [$userId], group: $group);

        $this->entityManager->flush();

        return ['group' => $group];
    }

    public function createAndAddUserInGroup(User $user, string $groupName): void
    {
        /** @var Group $group */
        $group = $this->groupRepository->getOneByTitle(title: $groupName);

        if (!$group) {
            $group = new Group();
            $group
                ->setTitle(title: $groupName)
                ->setIsDeletable(isDeletable: false)
                ->setDescription(description: 'Group for ' . $groupName . ' Users')
                ->setSlug(slug: 'group-' . $groupName)
            ;

            $this->entityManager->persist($group);
            $this->entityManager->flush();
        }

        if (!$group) {
            $error = sprintf('Cannot find the group "%g"', $group->getId());
            $this->logger->error(message: __METHOD__ . ' addUsersInGroup: ' . $error);

            throw new UserError(message: $error);
        }

        $this->groupService->addUsersInGroupFromIds(
            users: [GlobalId::toGlobalId(type: 'User', id: $user->getId())],
            group: $group
        );

        $this->entityManager->flush();
    }

    private function wouldLeaveCustomProjectsWithoutGroups(Group $group): bool
    {
        /** @var Project $project */
        foreach ($group->getProjectsVisibleByTheGroup() as $project) {
            if (
                ProjectVisibilityMode::VISIBILITY_CUSTOM === $project->getVisibility()
                && 1 >= $project->getRestrictedViewerGroups()->count()
            ) {
                return true;
            }
        }

        return false;
    }
}
