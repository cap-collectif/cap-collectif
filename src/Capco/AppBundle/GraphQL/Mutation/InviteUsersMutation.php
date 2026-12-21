<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Interfaces\DateTime\Expirable;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\GroupRepository;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class InviteUsersMutation implements MutationInterface
{
    use MutationTrait;
    private const BATCH_SIZE = 800;

    public function __construct(
        private readonly TokenGenerator $tokenGenerator,
        private readonly EntityManagerInterface $em,
        private readonly UserInviteRepository $userInviteRepository,
        private readonly UserRepository $userRepository,
        private readonly GroupRepository $groupRepository,
        private readonly Manager $manager
    ) {}

    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        [$emails, $role, $maxResults, $groupIds, $message, $redirectionUrl] = [
            array_filter(array: $args->offsetGet(offset: 'emails')),
            $args->offsetGet(offset: 'role'),
            $args->offsetGet(offset: 'maxResults'),
            $args->offsetGet(offset: 'groups'),
            $args->offsetGet(offset: 'message'),
            $args->offsetGet(offset: 'redirectionUrl'),
        ];

        $hostname = getenv(name: 'SYMFONY_ROUTER__REQUEST_CONTEXT__HOST');
        if ($redirectionUrl && !preg_match(pattern: '/' . $hostname . '/i', subject: (string) $redirectionUrl)) {
            throw new UserError(message: 'The hostname provided does not match a platform name from Cap Collectif');
        }

        if (null !== $message && mb_strlen(string: (string) $message) > 500) {
            throw new UserError(message: 'The message length cannot exceed 500 characters.');
        }

        $isAdmin = UserRole::ROLE_ADMIN === $role;
        $isProjectAdmin
            = $this->manager->isActive(name: Manager::project_admin)
            && UserRole::ROLE_PROJECT_ADMIN === $role;

        $existingInviteEmails = $this->userInviteRepository->findAllEmails();
        $existingUserEmails = $this->userRepository->findByEmails(emails: $emails);

        $transform = static fn (string $groupId) => GlobalId::fromGlobalId(globalId: $groupId)['id'];

        $mappedGroupIds = [];

        foreach ($groupIds as $key => $groupId) {
            $mappedGroupIds[$key] = $transform(groupId: $groupId);
        }

        $groupIds = $mappedGroupIds;
        $groupEntities = $this->groupRepository->findBy(criteria: ['id' => $groupIds]);
        $toUpdateEmails = [];
        $newInvitations = [];

        $insertions = 0;
        foreach ($emails as $email) {
            if (\in_array(needle: $email, haystack: $existingInviteEmails, strict: true)) {
                $toUpdateEmails[] = $email;

                continue;
            }
            if (\in_array(needle: $email, haystack: $existingUserEmails, strict: true)) {
                continue;
            }
            $invitation = UserInvite::invite(
                email: $email,
                isAdmin: $isAdmin,
                isProjectAdmin: $isProjectAdmin,
                token: $this->tokenGenerator->generateToken(),
                message: $message,
                redirectionUrl: $redirectionUrl
            );

            $invitation->addEmailMessage(emailMessage: new UserInviteEmailMessage(invitation: $invitation));

            foreach ($groupEntities as $groupEntity) {
                $invitation->addGroup(group: $groupEntity);
            }

            $newInvitations[] = $invitation;
            $this->em->persist($invitation);
            ++$insertions;
            if (0 === $insertions % self::BATCH_SIZE) {
                $this->em->flush();
                $this->em->clear(UserInvite::class);
            }
        }

        if (\count(value: $toUpdateEmails) > 0) {
            $userInvites = $this->userInviteRepository->findBy(criteria: ['email' => $toUpdateEmails]);
            foreach ($userInvites as $userInvite) {
                $userInvite
                    ->setExpiresAt(expiresAt: new \DateTimeImmutable(datetime: Expirable::EXPIRES_AT_PERIOD))
                    ->setIsAdmin(isAdmin: $isAdmin)
                    ->setIsProjectAdmin(isProjectAdmin: $isProjectAdmin)
                    ->setGroups(groups: new ArrayCollection(elements: $groupEntities))
                    ->setMessage(message: $message)
                    ->setRedirectionUrl(redirectionUrl: $redirectionUrl)
                ;
                $userInvite->addEmailMessage(emailMessage: new UserInviteEmailMessage(invitation: $userInvite));
            }
        }

        $this->em->flush();
        $offset = 0;
        $newInvitationEdges = [];
        foreach ($newInvitations as $key => $newInvitation) {
            $newInvitationEdges[$key] = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $offset++), node: $newInvitation);
        }
        $newInvitations = \array_slice(array: $newInvitationEdges, offset: 0, length: $maxResults);

        $offset = 0;
        $updatedInvitations = [];
        if ([] !== $toUpdateEmails) {
            foreach ($this->userInviteRepository->findByEmails(emails: $toUpdateEmails) as $key => $updatedInvitation) {
                $updatedInvitations[$key] = new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $offset++), node: $updatedInvitation);
            }
        }
        $updatedInvitations = \array_slice(array: $updatedInvitations, offset: 0, length: $maxResults);

        return compact('newInvitations', 'updatedInvitations');
    }
}
