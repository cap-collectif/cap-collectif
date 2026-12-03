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
        parent::__construct($mailer, $siteParams, $router, $localeResolver);
    }

    public function newEmailConfirmation(User $user): void
    {
        if (null === $user->getNewEmailToConfirm() || '' === $user->getNewEmailToConfirm()) {
            $this->logger->error(__METHOD__ . ' user newemail can not be empty');

            return;
        }
        if (null === $user->getNewEmailConfirmationToken()) {
            $this->logger->error(__METHOD__ . ' user confirmation token must exist');

            return;
        }

        $this->mailer->createAndSendMessage(
            UserNewEmailConfirmationMessage::class,
            $user,
            ['confirmationURL' => $this->userConfirmNewEmailUrlResolver->__invoke($user)],
            $user,
            $user->getNewEmailToConfirm()
        );

        $this->mailer->createAndSendMessage(
            UserConfirmEmailChangedMessage::class,
            $user,
            ['date' => $user->getUpdatedAt()],
            $user
        );
    }

    public function emailConfirmation(User $user): void
    {
        if (null === $user->getConfirmationToken()) {
            $this->logger->error(__METHOD__ . ' user confirmation token must exist');
        }

        $this->mailer->createAndSendMessage(
            UserNewEmailConfirmationMessage::class,
            $user,
            ['confirmationURL' => $this->userConfirmNewEmailUrlResolver->__invoke($user)],
            $user,
            $user->getNewEmailToConfirm()
        );
    }

    public function passwordChangeConfirmation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            UserNewPasswordConfirmationMessage::class,
            $user,
            ['date' => $user->getUpdatedAt()],
            $user
        );
    }

    public function remingAccountConfirmation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            UserAccountConfirmationReminderMessage::class,
            $user,
            ['confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke($user)],
            $user
        );
    }

    public function remindingEmailConfirmationBeforeStepEnd(
        string $email,
        string $username,
        string $urlConfirmation,
        string $projectTitle
    ): void {
        $user = (new User())->setEmail($email)->setUsername($username);
        $this->mailer->createAndSendMessage(
            UserAccountConfirmationStepReminderMessage::class,
            $user,
            [
                'confirmationURL' => $urlConfirmation,
                'projectTitle' => $projectTitle,
            ],
            $user
        );
    }

    public function onAccountConfirmationParticipation(User $user): void
    {
        $this->mailer->createAndSendMessage(
            UserAccountConfirmationParticipationMessage::class,
            $user,
            [
                'confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke(
                    $user
                ),
                'organizationName' => $this->siteParams->getValue('global.site.organization_name'),
                'platformName' => $this->siteParams->getValue('global.site.fullname'),
            ],
            $user
        );
    }

    public function sendConfirmationEmailMessage(User $user): void
    {
        if (null === $user->getEmail() || '' === $user->getEmail()) {
            $this->logger->error(__METHOD__ . ' user email can not be empty');

            return;
        }
        if (null === $user->getConfirmationToken()) {
            $this->logger->error(__METHOD__ . ' user must have confirmation token');

            return;
        }
        $this->mailer->createAndSendMessage(
            UserRegistrationConfirmationMessage::class,
            $user,
            [
                'profileURL' => $this->userUrlResolver->__invoke($user),
                'confirmationURL' => $this->userRegistrationConfirmationUrlResolver->__invoke(
                    $user
                ),
            ],
            $user
        );
    }

    public function sendResettingEmailMessage(User $user): void
    {
        $this->mailer->createAndSendMessage(
            UserResettingPasswordMessage::class,
            $user,
            ['confirmationURL' => $this->userResettingPasswordUrlResolver->__invoke($user)],
            $user
        );
    }
}
