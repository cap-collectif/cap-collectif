<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\GraphQL\Resolver\User\UserConfirmNewEmailUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserRegistrationConfirmationUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserResettingPasswordUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\User\UserAccountConfirmationParticipationMessage;
use Capco\AppBundle\Mailer\Message\User\UserAccountConfirmationReminderMessage;
use Capco\AppBundle\Mailer\Message\User\UserAccountConfirmationStepReminderMessage;
use Capco\AppBundle\Mailer\Message\User\UserConfirmEmailChangedMessage;
use Capco\AppBundle\Mailer\Message\User\UserNewEmailConfirmationMessage;
use Capco\AppBundle\Mailer\Message\User\UserNewPasswordConfirmationMessage;
use Capco\AppBundle\Mailer\Message\User\UserRegistrationConfirmationMessage;
use Capco\AppBundle\Mailer\Message\User\UserResettingPasswordMessage;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\RouterInterface;

class UserNotifier extends BaseNotifier
{
    public function __construct(
        RouterInterface $router,
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        private readonly UserRegistrationConfirmationUrlResolver $userRegistrationConfirmationUrlResolver,
        private readonly UserConfirmNewEmailUrlResolver $userConfirmNewEmailUrlResolver,
        private readonly UserUrlResolver $userUrlResolver,
        private readonly UserResettingPasswordUrlResolver $userResettingPasswordUrlResolver,
        private readonly LoggerInterface $logger,
        LocaleResolver $localeResolver
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function newEmailConfirmation(User $user): void
    {
        if (null === $user->getNewEmailToConfirm() || '' === $user->getNewEmailToConfirm()) {
            $this->logger->error(message: __METHOD__ . ' user newemail can not be empty');

            return;
        }
        if (null === $user->getNewEmailConfirmationToken()) {
            $this->logger->error(message: __METHOD__ . ' user confirmation token must exist');

            return;
        }

        $this->mailer->createAndSendMessage(
            type: UserNewEmailConfirmationMessage::class,
            element: $user,
            params: ['confirmationURL' => $this->userConfirmNewEmailUrlResolver->__invoke(user: $user)],
            recipient: $user,
            recipientEmail: $user->getNewEmailToConfirm()
        );

        $this->mailer->createAndSendMessage(
            type: UserConfirmEmailChangedMessage::class,
            element: $user,
            params: ['date' => $user->getUpdatedAt()],
            recipient: $user
        );
    }

    public function emailConfirmation(User $user): void
    {
        if (null === $user->getConfirmationToken()) {
            $this->logger->error(message: __METHOD__ . ' user confirmation token must exist');
        }

        $this->mailer->createAndSendMessage(
            type: UserNewEmailConfirmationMessage::class,
            element: $user,
            params: ['confirmationURL' => $this->userConfirmNewEmailUrlResolver->__invoke(user: $user)],
            recipient: $user,
            recipientEmail: $user->getNewEmailToConfirm()
        );
    }

    public function passwordChangeConfirmation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            type: UserNewPasswordConfirmationMessage::class,
            element: $user,
            params: ['date' => $user->getUpdatedAt()],
            recipient: $user
        );
    }

    public function remingAccountConfirmation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            type: UserAccountConfirmationReminderMessage::class,
            element: $user,
            params: ['confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke(user: $user)],
            recipient: $user
        );
    }

    public function remindingEmailConfirmationBeforeStepEnd(
        string $email,
        string $username,
        string $urlConfirmation,
        string $projectTitle
    ): void {
        $user = (new User())->setEmail(email: $email)->setUsername(username: $username);
        $this->mailer->createAndSendMessage(
            type: UserAccountConfirmationStepReminderMessage::class,
            element: $user,
            params: [
                'confirmationURL' => $urlConfirmation,
                'projectTitle' => $projectTitle,
            ],
            recipient: $user
        );
    }

    public function onAccountConfirmationParticipation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            type: UserAccountConfirmationParticipationMessage::class,
            element: $user,
            params: [
                'confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke(
                    user: $user
                ),
                'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
                'platformName' => $this->siteParams->getValue(key: 'global.site.fullname'),
            ],
            recipient: $user
        );
    }

    public function sendConfirmationEmailMessage(User $user): void
    {
        if (null === $user->getEmail() || '' === $user->getEmail()) {
            $this->logger->error(message: __METHOD__ . ' user email can not be empty');

            return;
        }
        if (null === $user->getConfirmationToken()) {
            $this->logger->error(message: __METHOD__ . ' user must have confirmation token');

            return;
        }
        $this->mailer->createAndSendMessage(
            type: UserRegistrationConfirmationMessage::class,
            element: $user,
            params: [
                'profileURL' => $this->userUrlResolver->__invoke(user: $user),
                'confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke(
                    user: $user
                ),
            ],
            recipient: $user
        );
    }

    public function sendResettingEmailMessage(User $user): void
    {
        $this->mailer->createAndSendMessage(
            type: UserResettingPasswordMessage::class,
            element: $user,
            params: ['confirmationURL' => $this->userResettingPasswordUrlResolver->__invoke(user: $user)],
            recipient: $user
        );
    }
}
