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
        if (!$this->manager->isActive(name: Manager::user_anonymization_automated)) {
            $this->logger->warning(message: Manager::user_anonymization_automated . ' feature must be enabled');

            return;
        }

        $inactivityLimitDate = (new \DateTimeImmutable())->modify(modifier: '-' . $this->anonymizationInactivityDays . ' days');
        $inactiveUsers = [] === $message->userIds ? [] : $this->userRepository->findInactiveUsersEmailAndAnonToken(
            inactivityLimitDate: $inactivityLimitDate,
            limit: \count(value: $message->userIds),
            ids: $message->userIds
        );
        $inactiveParticipants = [] === $message->participantIds ? [] : $this->participantRepository->findInactiveParticipantsEmailAndAnonToken(
            inactivityLimitDate: $inactivityLimitDate,
            limit: \count(value: $message->participantIds),
            ids: $message->participantIds
        );
        $senderEmail = $this->siteParams->getValue(key: 'admin.mail.notifications.send_address');
        $subject = $this->translator->trans(id: 'user-anonymization-email-subject');
        $templateBase = $this->getTemplateBase();
        $sendFailed = false;

        foreach ($inactiveUsers as $user) {
            $processed = $this->userRepository->processAnonymizationReminder(
                id: $user['id'],
                email: $user['email'],
                lastLogin: $user['lastLogin'],
                inactivityLimitDate: $inactivityLimitDate,
                messageId: $user['anonymizationReminderMessageId'],
                reminderDays: $this->anonymizationInactivityEmailReminderDays,
                sendOrCheck: function (?string $messageId) use ($user, $senderEmail, $subject, $templateBase): bool|string|null {
                    if (null !== $messageId) {
                        return $this->mailChimpClient->wasMessageSent(id: $messageId);
                    }

                    $message = new MailSingleRecipientMessage(
                        senderEmail: $senderEmail,
                        recipientEmail: $user['email'],
                        subject: $subject,
                        htmlContent: $this->getTemplateContent(token: $user['anonymizationReminderEmailToken'], templateBase: $templateBase),
                    );

                    try {
                        return $this->bus->dispatch($message)->last(stampFqcn: HandledStamp::class)?->getResult() ?? false;
                    } catch (HandlerFailedException) {
                        return false;
                    }
                }
            );
            if (!$processed) {
                $sendFailed = true;
                $this->logger->warning(message: 'Could not send anonymization reminder to user.', context: [
                    'userId' => $user['id'],
                ]);
            }
        }

        foreach ($inactiveParticipants as $participant) {
            $processed = $this->participantRepository->processAnonymizationReminder(
                id: $participant['id'],
                email: $participant['email'],
                lastContributedAt: $participant['lastContributedAt'],
                messageId: $participant['anonymizationReminderMessageId'],
                reminderDays: $this->anonymizationInactivityEmailReminderDays,
                sendOrCheck: function (?string $messageId) use ($participant, $senderEmail, $subject, $templateBase): bool|string|null {
                    if (null !== $messageId) {
                        return $this->mailChimpClient->wasMessageSent(id: $messageId);
                    }

                    $message = new MailSingleRecipientMessage(
                        senderEmail: $senderEmail,
                        recipientEmail: $participant['email'],
                        subject: $subject,
                        htmlContent: $this->getTemplateContent(token: $participant['anonymizationReminderEmailToken'], templateBase: $templateBase),
                    );

                    try {
                        $envelope = $this->bus->dispatch($message);
                    } catch (HandlerFailedException) {
                        return false;
                    }

                    return $envelope->last(stampFqcn: HandledStamp::class)?->getResult() ?? false;
                }
            );

            if (!$processed) {
                $sendFailed = true;
                $this->logger->warning(message: 'Could not send anonymization reminder to participant.', context: [
                    'participantId' => $participant['id'],
                ]);
            }
        }

        if ($sendFailed) {
            throw new \RuntimeException(message: 'Anonymization reminders processing failed.');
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
        $preserveDataUrl = $this->router->generate(name: 'preserve_account_data', parameters: [
            'token' => $token,
        ], referenceType: RouterInterface::ABSOLUTE_URL);

        return $this->twig->render(name: '@CapcoMail/anonymizationReminderEmail.html.twig', context: array_merge($templateBase, [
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
            name: 'app_homepage',
            parameters: ['_locale' => $this->localeResolver->getDefaultLocaleCodeForRequest()],
            referenceType: RouterInterface::ABSOLUTE_URL
        );

        return [
            'siteName' => $this->siteParams->getValue(key: 'global.site.fullname'),
            'logo' => $this->siteImageRuntime->getAppLogoUrl(),
            'baseUrl' => $baseUrl,
            'user_locale' => $this->translator->getLocale(),
            'day' => $this->anonymizationInactivityEmailReminderDays,
        ];
    }
}
