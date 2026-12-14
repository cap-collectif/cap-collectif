<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Edge;

class RelaunchUserInvitationsMutation implements MutationInterface
{
    use MutationTrait;
    private const BATCH_SIZE = 800;

    public function __construct(
        private readonly TokenGenerator $tokenGenerator,
        private readonly UserInviteRepository $userInviteRepository,
        private readonly EntityManagerInterface $entityManager
    ) {}

    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $invitationEmails = $args->offsetGet(offset: 'emails');
        $invitations = $this->userInviteRepository->getExpiredInvitationByEmails(emails: $invitationEmails);

        $insertions = 0;
        foreach ($invitations as $invitation) {
            $invitation
                ->setExpiresAt((new \DateTimeImmutable())->modify(modifier: UserInvite::EXPIRES_AT_PERIOD))
                ->setToken($this->tokenGenerator->generateToken())
                ->addEmailMessage(new UserInviteEmailMessage(invitation: $invitation))
            ;

            ++$insertions;
            if (0 === $insertions % self::BATCH_SIZE) {
                $this->entityManager->flush();
                $this->entityManager->clear(UserInviteEmailMessage::class);
            }
        }

        $this->entityManager->flush();
        $this->entityManager->clear(UserInviteEmailMessage::class);

        $offset = 0;
        $transform = static function (UserInvite $invite) use (&$offset) {
            return new Edge(cursor: ConnectionBuilder::offsetToCursor(offset: $offset++), node: $invite);
        };

        $relaunchedInvitations = [];

        foreach ($invitations as $key => $invite) {
            $relaunchedInvitations[$key] = $transform(invite: $invite);
        }

        return ['relaunchedInvitations' => $relaunchedInvitations];
    }
}
