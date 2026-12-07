<?php

namespace Capco\AppBundle\MessageHandler;

use Capco\AppBundle\Message\AnonymizationReminderMessage;
use Capco\AppBundle\Message\MailSingleRecipientMessage;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\Service\MailChimpClient;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\SiteImageRuntime;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

#[AsMessageHandler(fromTransport: 'anonymization_reminders', handles: AnonymizationReminderMessage::class)]
final class AnonymizationReminderMessageHandler
{
    public function __construct(
        private readonly int $anonymizationInactivityDays,
        private readonly int $anonymizationInactivityEmailReminderDays,
        private readonly UserRepository $userRepository,
        private readonly ParticipantRepository $participantRepository,
        private readonly Environment $twig,
        private readonly RouterInterface $router,
        private readonly LocaleResolver $localeResolver,
        private readonly SiteParameterResolver $siteParams,
        private readonly TranslatorInterface $translator,
        private readonly Manager $manager,
        private readonly LoggerInterface $logger,
        private readonly MessageBusInterface $bus,
        private readonly MailChimpClient $mailChimpClient,
        private readonly SiteImageRuntime $siteImageRuntime,
    ) {}

    public function __invoke(AnonymizationReminderMessage $message): void
    {
        if (!$this->manager->isActive(Manager::user_anonymization_automated)) {
            $this->logger->warning(Manager::user_anonymization_automated . ' feature must be enabled');

            return;
        }

        $inactivityLimitDate = (new \DateTimeImmutable())->modify('-' . $this->anonymizationInactivityDays . ' days');
        $inactiveUsers = [] === $message->userIds ? [] : $this->userRepository->findInactiveUsersEmailAndAnonToken(
            inactivityLimitDate: $inactivityLimitDate,
            limit: \count($message->userIds),
            ids: $message->userIds
        );
        $inactiveParticipants = [] === $message->participantIds ? [] : $this->participantRepository->findInactiveParticipantsEmailAndAnonToken(
            inactivityLimitDate: $inactivityLimitDate,
            limit: \count($message->participantIds),
            ids: $message->participantIds
        );
        $senderEmail = $this->siteParams->getValue('admin.mail.notifications.send_address');
        $subject = $this->translator->trans('user-anonymization-email-subject');
        $templateBase = $this->getTemplateBase();
        $sendFailed = false;

        foreach ($inactiveUsers as $user) {
            $processed = $this->userRepository->processAnonymizationReminder(
                $user['id'],
                $user['email'],
                $user['lastLogin'],
                $inactivityLimitDate,
                $user['anonymizationReminderMessageId'],
                $this->anonymizationInactivityEmailReminderDays,
                function (?string $messageId) use ($user, $senderEmail, $subject, $templateBase): bool|string|null {
                    if (null !== $messageId) {
                        return $this->mailChimpClient->wasMessageSent($messageId);
                    }

                    $message = new MailSingleRecipientMessage(
                        senderEmail: $senderEmail,
                        recipientEmail: $user['email'],
                        subject: $subject,
                        htmlContent: $this->getTemplateContent($user['anonymizationReminderEmailToken'], $templateBase),
                    );

                    try {
                        return $this->bus->dispatch($message)->last(HandledStamp::class)?->getResult() ?? false;
                    } catch (HandlerFailedException) {
                        return false;
                    }
                }
            );
            if (!$processed) {
                $sendFailed = true;
                $this->logger->warning('Could not send anonymization reminder to user.', [
                    'userId' => $user['id'],
                ]);
            }
        }

        foreach ($inactiveParticipants as $participant) {
            $processed = $this->participantRepository->processAnonymizationReminder(
                $participant['id'],
                $participant['email'],
                $participant['lastContributedAt'],
                $participant['anonymizationReminderMessageId'],
                $this->anonymizationInactivityEmailReminderDays,
                function (?string $messageId) use ($participant, $senderEmail, $subject, $templateBase): bool|string|null {
                    if (null !== $messageId) {
                        return $this->mailChimpClient->wasMessageSent($messageId);
                    }

                    $message = new MailSingleRecipientMessage(
                        senderEmail: $senderEmail,
                        recipientEmail: $participant['email'],
                        subject: $subject,
                        htmlContent: $this->getTemplateContent($participant['anonymizationReminderEmailToken'], $templateBase),
                    );

                    try {
                        $envelope = $this->bus->dispatch($message);
                    } catch (HandlerFailedException) {
                        return false;
                    }

                    return $envelope->last(HandledStamp::class)?->getResult() ?? false;
                }
            );

            if (!$processed) {
                $sendFailed = true;
                $this->logger->warning('Could not send anonymization reminder to participant.', [
                    'participantId' => $participant['id'],
                ]);
            }
        }

        if ($sendFailed) {
            throw new \RuntimeException('Anonymization reminders processing failed.');
        }
    }

    /**
     * @param array{
     *     siteName: null|string,
     *     logo: null|string,
     *     baseUrl: string,
     *     user_locale: null|string,
     *     day: int
     * } $templateBase
     */
    private function getTemplateContent(string $token, array $templateBase): string
    {
        $preserveDataUrl = $this->router->generate('preserve_account_data', [
            'token' => $token,
        ], RouterInterface::ABSOLUTE_URL);

        return $this->twig->render('@CapcoMail/anonymizationReminderEmail.html.twig', array_merge($templateBase, [
            'preserveDataUrl' => $preserveDataUrl,
        ]));
    }

    /**
     * @return array{
     *     siteName: null|string,
     *     logo: null|string,
     *     baseUrl: string,
     *     user_locale: null|string,
     *     day: int
     * }
     */
    private function getTemplateBase(): array
    {
        $baseUrl = $this->router->generate(
            'app_homepage',
            ['_locale' => $this->localeResolver->getDefaultLocaleCodeForRequest()],
            RouterInterface::ABSOLUTE_URL
        );

        return [
            'siteName' => $this->siteParams->getValue('global.site.fullname'),
            'logo' => $this->siteImageRuntime->getAppLogoUrl(),
            'baseUrl' => $baseUrl,
            'user_locale' => $this->translator->getLocale(),
            'day' => $this->anonymizationInactivityEmailReminderDays,
        ];
    }
}
