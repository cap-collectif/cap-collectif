<?php

namespace Capco\AppBundle\GraphQL\Mutation\Organization;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Mailer\Message\AbstractMessage;
use Capco\AppBundle\Repository\Organization\PendingOrganizationInvitationRepository;
use Capco\AppBundle\Security\OrganizationVoter;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class InviteOrganizationMemberMutation implements MutationInterface
{
    use MutationTrait;

    final public const ORGANIZATION_NOT_FOUND = 'ORGANIZATION_NOT_FOUND';
    final public const USER_ALREADY_MEMBER = 'USER_ALREADY_MEMBER';
    final public const USER_ALREADY_MEMBER_OF_ANOTHER_ORGANIZATION = 'USER_ALREADY_MEMBER_OF_ANOTHER_ORGANIZATION';
    final public const USER_ALREADY_INVITED = 'USER_ALREADY_INVITED';
    final public const USER_NOT_ONLY_ROLE_USER = 'USER_NOT_ONLY_ROLE_USER';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly UserRepository $userRepository,
        private readonly PendingOrganizationInvitationRepository $pendingOrganizationInvitationRepository,
        private readonly TokenGenerator $tokenGenerator,
        private readonly TranslatorInterface $translator,
        private readonly SiteParameterResolver $siteParameter,
        private readonly Publisher $publisher,
        private readonly LoggerInterface $logger,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        [$organizationId, $email, $role] = $this->getData(input: $input);
        $organization = $this->globalIdResolver->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer);
        if (!$organization instanceof Organization) {
            return ['errorCode' => self::ORGANIZATION_NOT_FOUND];
        }

        $user = $this->userRepository->findOneByCanonicalEmail(email: $email);

        // we can only invite user with ROLE_USER
        if ($user instanceof User && $user->isProjectAdmin()) {
            return ['errorCode' => self::USER_NOT_ONLY_ROLE_USER];
        }

        if ($user instanceof User && $organization->isUserMember(user: $user)) {
            return ['errorCode' => self::USER_ALREADY_MEMBER];
        }

        if ($user instanceof User && $user->isOrganizationMember()) {
            return ['errorCode' => self::USER_ALREADY_MEMBER_OF_ANOTHER_ORGANIZATION];
        }
        if ($this->isUserAlreadyInvited(organization: $organization, user: $user, email: $email)) {
            return ['errorCode' => self::USER_ALREADY_INVITED];
        }

        $invitation = $this->invite(user: $user, email: $email, organization: $organization, role: $role, viewer: $viewer);

        // user not exist, send an invitation for registration
        if (!$invitation->getUser()) {
            $this->inviteUserToRegister(invitation: $invitation);

            return ['invitation' => $invitation];
        }

        try {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::ORGANIZATION_MEMBER_INVITATION,
                message: new Message(
                    body: json_encode(value: [
                        'id' => $invitation->getId(),
                    ])
                )
            );
        } catch (\RuntimeException) {
            $this->logger->error(message: self::class . ': could not publish to rabbitmq.');
        }

        return ['invitation' => $invitation];
    }

    public function isGranted(string $organizationId, ?User $viewer): bool
    {
        if (!$viewer) {
            return false;
        }

        $organization = $this->globalIdResolver->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer);

        return $organization instanceof Organization
            && $this->authorizationChecker->isGranted(OrganizationVoter::EDIT, $organization);
    }

    private function isUserAlreadyInvited(
        Organization $organization,
        ?User $user,
        ?string $email = null
    ): bool {
        return (bool) $this->pendingOrganizationInvitationRepository->findOneByEmailOrUserAndOrganization(
            organization: $organization,
            user: $user,
            email: $email
        );
    }

    private function getData(Argument $input): array
    {
        $organizationId = $input->offsetGet(offset: 'organizationId');
        $email = $input->offsetGet(offset: 'email');
        $role = $input->offsetGet(offset: 'role');

        return [$organizationId, $email, $role];
    }

    private function invite(
        ?User $user,
        ?string $email,
        Organization $organization,
        string $role,
        User $viewer
    ): PendingOrganizationInvitation {
        $token = $this->tokenGenerator->generateToken();
        $invitation = PendingOrganizationInvitation::makeInvitation(
            organization: $organization,
            role: $role,
            token: $token,
            creator: $viewer,
            user: $user,
            email: $email
        );
        $this->em->persist($invitation);
        $this->em->flush();

        return $invitation;
    }

    private function inviteUserToRegister(PendingOrganizationInvitation $invitation): void
    {
        $message = $this->translator->trans(
            id: 'organization_invitation.content',
            parameters: [
                'plateformName' => AbstractMessage::escape(
                    string: $this->siteParameter->getValue(key: 'global.site.fullname')
                ),
            ],
            domain: 'CapcoAppBundle'
        );

        $userInvite = UserInvite::invite(
            email: $invitation->getEmail(),
            isAdmin: false,
            isProjectAdmin: false,
            token: $invitation->getToken(),
            message: $message,
        )->setOrganization(organization: $invitation->getOrganization());
        $emailMessage = new UserInviteEmailMessage(invitation: $userInvite);
        $emailMessage->setMessageType(messageType: CapcoAppBundleMessagesTypes::USER_INVITE_INVITATION_BY_ORGANIZATION);
        // on UserInviteEmailMessageListener postPersist send email to invite user
        $userInvite->addEmailMessage(emailMessage: $emailMessage);

        $this->em->persist($userInvite);
        $this->em->flush();
    }
}
