<?php

namespace Capco\AppBundle\GraphQL\Mutation\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\OrganizationVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class KickFromOrganizationMutation implements MutationInterface
{
    use MutationTrait;

    final public const ORGANIZATION_NOT_FOUND = 'ORGANIZATION_NOT_FOUND';
    final public const USER_NOT_MEMBER = 'USER_NOT_MEMBER';

    public function __construct(
        private readonly GlobalIdResolver $resolver,
        private readonly EntityManagerInterface $manager,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    /**
     * @return array<string, string>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        try {
            $organization = $this->getOrganization(input: $input, viewer: $viewer);
            $user = $this->getUser(input: $input, viewer: $viewer);
            self::checkIsMemberOfOrganization(organization: $organization, user: $user);
            $deletedMemberShipId = $this->doKick(organization: $organization, user: $user);

            return compact(var_name: 'deletedMemberShipId');
        } catch (UserError $exception) {
            return ['errorCode' => $exception->getMessage()];
        }
    }

    private function doKick(Organization $organization, User $user): string
    {
        $memberShipToCancel = null;
        foreach ($organization->getMembers() as $memberShip) {
            if ($memberShip->getUser() === $user) {
                $memberShipToCancel = $memberShip;

                break;
            }
        }

        $memberShipToCancelId = GlobalId::toGlobalId(type: 'OrganizationMember', id: $memberShipToCancel->getId());

        $organization->removeMember(member: $memberShipToCancel);
        $this->manager->remove($memberShipToCancel);
        $this->manager->flush();

        return $memberShipToCancelId;
    }

    private function getOrganization(Argument $input, User $viewer): Organization
    {
        $organization = $this->resolver->resolve(
            uuidOrGlobalId: $input->offsetGet(offset: 'organizationId'),
            userOrAnon: $viewer
        );

        if ($organization && $this->authorizationChecker->isGranted(OrganizationVoter::KICK, $organization)) {
            return $organization;
        }

        throw new UserError(message: self::ORGANIZATION_NOT_FOUND);
    }

    private function getUser(Argument $input, User $viewer): User
    {
        $user = $this->resolver->resolve(
            uuidOrGlobalId: $input->offsetGet(offset: 'userId'),
            userOrAnon: $viewer
        );

        if (null === $user) {
            throw new UserError(message: self::USER_NOT_MEMBER);
        }

        return $user;
    }

    private static function checkIsMemberOfOrganization(Organization $organization, User $user): void
    {
        if (!$organization->isUserMember(user: $user)) {
            throw new UserError(message: self::USER_NOT_MEMBER);
        }
    }
}
