<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Organization\PendingOrganizationInvitation;
use Capco\AppBundle\Entity\UserInvite;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Notifier\UserNotifier;
use Capco\AppBundle\Repository\Organization\PendingOrganizationInvitationRepository;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\AppBundle\Security\RateLimiter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Utils\RequestGuesserInterface;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\ApiRegistrationFormType;
use Capco\UserBundle\Handler\UserInvitationHandler;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class RegisterMutation implements MutationInterface
{
    use MutationTrait;

    final public const EMAIL_ALREADY_USED = 'EMAIL_ALREADY_USED';
    final public const EMAIL_DOMAIN_NOT_AUTHORIZED = 'EMAIL_DOMAIN_NOT_AUTHORIZED';
    final public const CAPTCHA_INVALID = 'CAPTCHA_INVALID';
    final public const REGISTER_FEATURE_NOT_ENABLED = 'REGISTER_FEATURE_NOT_ENABLED';
    final public const USERNAME_BLANK = 'USERNAME_BLANK';
    final public const EMAIL_BLANK = 'EMAIL_BLANK';
    final public const PASSWORD_BLANK = 'PASSWORD_BLANK';
    final public const EMAIL_THROWABLE = 'EMAIL_THROWABLE';
    final public const NO_EXTRA_FIELDS = 'NO_EXTRA_FIELDS';
    final public const RATE_LIMITER_ACTION = 'RegisterMutation';
    final public const RATE_LIMIT_REACHED = 'RATE_LIMIT_REACHED';

    public function __construct(
        private readonly Manager $toggleManager,
        private readonly UserInviteRepository $userInviteRepository,
        private readonly LoggerInterface $logger,
        private readonly TranslatorInterface $translator,
        private readonly TokenGenerator $tokenGenerator,
        private readonly UserNotifier $notifier,
        private readonly FormFactoryInterface $formFactory,
        private readonly ResponsesFormatter $responsesFormatter,
        private readonly UserInvitationHandler $userInvitationHandler,
        private readonly PendingOrganizationInvitationRepository $organizationInvitationRepository,
        private readonly EntityManagerInterface $em,
        private readonly RateLimiter $rateLimiter,
        private readonly RequestGuesserInterface $requestGuesser
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $this->rateLimiter->setLimit(limit: 3);

        if (
            false
            === $this->rateLimiter->canDoAction(
                action: self::RATE_LIMITER_ACTION,
                identifier: $this->requestGuesser->getClientIp()
            )
        ) {
            return [
                'user' => null,
                'errorsCode' => [self::RATE_LIMIT_REACHED],
            ];
        }

        $data = $args->getArrayCopy();
        $invitationToken = $data['invitationToken'] ?? '';
        unset($data['invitationToken']);

        $invitation = $this->getInvitation(invitationToken: $invitationToken, email: $data['email']);
        $organizationInvitation = $this->getInvitationFromOrganization(
            invitationToken: $invitationToken,
            email: $data['email']
        );

        if (!$this->isRegistrationAllowed(invitation: $invitation, organizationInvitation: $organizationInvitation)) {
            // If the request is not made from an invitation and the feature toggle is not active
            // e.g traditional registration flow
            $message = sprintf(
                '%s (%s)',
                $this->translator->trans(id: 'error.feature_not_enabled', parameters: [], domain: 'CapcoAppBundle'),
                'registration'
            );
            $this->logger->warning(message: $message);

            return ['user' => null, 'errorsCode' => [self::REGISTER_FEATURE_NOT_ENABLED]];
        }

        $user = new User();
        $data = $this->setUserLocal(data: $data, user: $user);

        $form = $this->formFactory->create(type: ApiRegistrationFormType::class, data: $user);
        if (isset($data['responses'])) {
            $data['responses'] = $this->responsesFormatter->format(responses: $data['responses']);
        }
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            $errorsMap = [
                'already_used_email' => self::EMAIL_ALREADY_USED,
                'check_email.domain' => self::EMAIL_DOMAIN_NOT_AUTHORIZED,
                'recaptcha.invalid' => self::CAPTCHA_INVALID,
                'username.blank' => self::USERNAME_BLANK,
                'password.blank' => self::PASSWORD_BLANK,
                'email.blank' => self::EMAIL_BLANK,
                'email.throwable' => self::EMAIL_THROWABLE,
                'This form should not contain extra fields.' => self::NO_EXTRA_FIELDS,
            ];

            $errors = [];
            foreach ($form->getErrors(deep: true) as $error) {
                $message = $error->getMessageTemplate();
                if (isset($errorsMap[$message])) {
                    $errors[] = $errorsMap[$message];
                }
            }

            return ['user' => null, 'errorsCode' => $errors];
        }

        // This allow the user to login
        $user->setEnabled(enabled: true);

        if (!$invitation && !$organizationInvitation) {
            // We generate a confirmation token to validate email
            $token = $this->tokenGenerator->generateToken();
            $user->setConfirmationToken(confirmationToken: $token);
            $this->notifier->sendConfirmationEmailMessage(user: $user);
        }

        if ($organizationInvitation instanceof PendingOrganizationInvitation) {
            $organization = $organizationInvitation->getOrganization();
            $role = $organizationInvitation->getRole();
            $memberOfOrganization = OrganizationMember::create(organization: $organization, user: $user, role: $role);
            $user->addMemberOfOrganization(organizationMember: $memberOfOrganization);
            $this->em->remove($organizationInvitation);
        }

        $this->userInvitationHandler->handleUserInvite(user: $user);
        $this->userInvitationHandler->handleUserOrganizationInvite(user: $user);
        $this->em->persist($user);
        $this->em->flush();

        return ['user' => $user, 'errorsCode' => null];
    }

    private function getInvitation($invitationToken, $email): ?UserInvite
    {
        return $this->userInviteRepository->findOneByTokenNotExpiredAndEmail(
            token: $invitationToken,
            email: $email
        );
    }

    private function getInvitationFromOrganization(
        $invitationToken,
        $email
    ): ?PendingOrganizationInvitation {
        return $this->organizationInvitationRepository->findOneBy(criteria: [
            'token' => $invitationToken,
            'email' => $email,
        ]);
    }

    private function isRegistrationAllowed(
        ?UserInvite $invitation,
        ?PendingOrganizationInvitation $organizationInvitation
    ): bool {
        $gotInvitation = $invitation || $organizationInvitation;

        return $gotInvitation || $this->toggleManager->isActive(name: Manager::registration);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function setUserLocal(array $data, User $user): array
    {
        if ($this->toggleManager->isActive(name: Manager::multilangue)) {
            if (isset($data['locale']) && $data['locale']) {
                $user->setLocale(locale: $data['locale']);
            }
        }
        unset($data['locale']);

        return $data;
    }
}
