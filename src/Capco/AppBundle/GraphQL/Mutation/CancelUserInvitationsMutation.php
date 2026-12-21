<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\UserInviteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class CancelUserInvitationsMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserInviteRepository $repository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $invitationsEmails = $args->offsetGet(offset: 'invitationsEmails');
        $invitations = $this->repository->findByEmails(emails: $invitationsEmails);
        $invitationsIds = [];

        foreach ($invitations as $key => $invitation) {
            $invitationsIds[$key] = $invitation->getId();
        }

        $entity = UserInvite::class;
        $this->em
            ->createQuery(
                dql: <<<DQL
                    DELETE {$entity} ui WHERE ui.id IN (:ids)
                    DQL
            )
            ->execute(parameters: [
                'ids' => $invitationsIds,
            ])
        ;

        $transform = fn (string $invitationId) => GlobalId::toGlobalId(type: 'UserInvite', id: $invitationId);

        $encodedInvitationsIds = [];

        foreach ($invitationsIds as $key => $invitationId) {
            $encodedInvitationsIds[$key] = $transform(invitationId: $invitationId);
        }

        return ['cancelledInvitationsIds' => $encodedInvitationsIds];
    }
}
