<?php

namespace Capco\AppBundle\Notifier;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\DBAL\Enum\MailerType;
use Capco\AppBundle\Entity\UserInviteEmailMessage;
use Capco\AppBundle\Exception\UserInviteMessageQueuedException;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\UserInvite\UserInviteNewInvitation;
use Capco\AppBundle\Mailer\Message\UserInvite\UserInviteNewInvitationByOrganization;
use Capco\AppBundle\Mailer\SenderEmailDomains\MailjetClient;
use Capco\AppBundle\Mailer\SenderEmailDomains\MandrillClient;
use Capco\AppBundle\Mailer\Transport\LastMailerDeliveryDetails;
use Capco\AppBundle\Resolver\LocaleResolver;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Mailer\Bridge\Mailchimp\Transport\MandrillApiTransport;
use Symfony\Component\Mailer\Bridge\Mailjet\Transport\MailjetApiTransport;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

final class UserInviteEmailMessageNotifier extends BaseNotifier
{
    public function __construct(
        MailerService $mailer,
        SiteParameterResolver $siteParams,
        RouterInterface $router,
        LocaleResolver $localeResolver,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
        private readonly MailjetClient $mailjetClient,
        private readonly MandrillClient $mandrillClient,
        private readonly LastMailerDeliveryDetails $deliveryDetails,
        private readonly Publisher $publisher,
    ) {
        parent::__construct(mailer: $mailer, siteParams: $siteParams, router: $router, localeResolver: $localeResolver);
    }

    public function onStatusCheckInvitation(
        UserInviteEmailMessage $emailMessage,
        string $providerClass
    ): bool {
        $inviteStatus = null;
        if (
            MailjetApiTransport::class === $providerClass
            && ($inviteMailjetId = $emailMessage->getMailerId())
        ) {
            $response = $this->mailjetClient->get(endPoint: 'message/' . $inviteMailjetId);
            $responseBody = json_decode(json: $response->getBody()->getContents(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
            $messageStatus = $responseBody['Data'][0]['Status'];
            if (MailjetClient::STATUS_QUEUED === $messageStatus) {
                throw new UserInviteMessageQueuedException(message: UserInviteMessageQueuedException::MESSAGE_DEFAULT_QUEUED);
            }

            $inviteStatus = \in_array(
                needle: $messageStatus,
                haystack: [
                    MailjetClient::STATUS_SENT,
                    MailjetClient::STATUS_OPENED,
                    MailjetClient::STATUS_CLICKED,
                ],
                strict: true
            )
                ? UserInviteEmailMessage::SENT
                : UserInviteEmailMessage::SEND_FAILURE;
            $emailMessage->setInternalStatus(internalStatus: $inviteStatus);
            $this->logger->info(
                message: '[USER-INVITE] invitation with id '
                    . $emailMessage->getId()
                    . ' got status : '
                    . $inviteStatus
            );
        }

        if (
            MandrillApiTransport::class === $providerClass
            && ($inviteMandrillId = $emailMessage->getMailerId())
        ) {
            $response = $this->mandrillClient->post(endPoint: 'messages/info', data: ['id' => $inviteMandrillId]);
            $messageStatus = json_decode(json: $response->getBody()->getContents(), associative: true)['state'];
            if (MandrillClient::STATUS_QUEUED === $messageStatus) {
                throw new UserInviteMessageQueuedException(message: UserInviteMessageQueuedException::MESSAGE_DEFAULT_QUEUED);
            }

            $inviteStatus
                = MandrillClient::STATUS_SENT === $messageStatus
                    ? UserInviteEmailMessage::SENT
                    : UserInviteEmailMessage::SEND_FAILURE;
            $emailMessage->setInternalStatus(internalStatus: $inviteStatus);
            $this->logger->info(
                message: '[USER-INVITE] invitation with id '
                    . $emailMessage->getId()
                    . ' got status : '
                    . $inviteStatus
            );
        }

        $this->entityManager->flush();

        return $inviteStatus && UserInviteEmailMessage::SEND_FAILURE === $inviteStatus;
    }

    public function onNewInvitation(UserInviteEmailMessage $emailMessage): bool
    {
        $invite = $emailMessage->getInvitation();
        $recipient = (new User())
            ->setLocale(locale: $this->siteParams->getDefaultLocale())
            ->setEmail(email: $invite->getEmail())
        ;

        $delivered = $this->mailer->createAndSendMessage(
            type: UserInviteNewInvitation::class,
            element: $invite,
            params: [
                'organizationName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
                'invitationMessage' => $invite->getMessage(),
                'invitationUrl' => $this->router->generate(
                    name: 'capco_app_user_invitation',
                    parameters: ['token' => $invite->getToken()],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                ),
            ],
            recipient: $recipient
        );

        return $this->deliver(emailMessage: $emailMessage, delivered: $delivered);
    }

    public function onNewInvitationByOrganization(UserInviteEmailMessage $emailMessage): bool
    {
        $invite = $emailMessage->getInvitation();
        $recipient = (new User())
            ->setLocale(locale: $this->siteParams->getDefaultLocale())
            ->setEmail(email: $invite->getEmail())
        ;
        $delivered = $this->mailer->createAndSendMessage(
            type: UserInviteNewInvitationByOrganization::class,
            element: $invite,
            params: [
                'platformName' => $this->siteParams->getValue(key: 'global.site.organization_name'),
                'organizationName' => $invite->getOrganization()->getTitle(),
                'invitationUrl' => $this->router->generate(
                    name: 'capco_app_user_invitation',
                    parameters: ['token' => $invite->getToken()],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                ),
            ],
            recipient: $recipient
        );

        return $this->deliver(emailMessage: $emailMessage, delivered: $delivered);
    }

    public function deliver(UserInviteEmailMessage $emailMessage, bool $delivered): bool
    {
        $mailerType = $this->deliveryDetails->getMailerType();
        $messageId = $this->deliveryDetails->getMessageId();
        $tracksProviderStatus = $messageId && \in_array(needle: $mailerType, haystack: [MailerType::MAILJET, MailerType::MANDRILL], strict: true);
        $emailMessage->setMailerType(mailerType: $mailerType);
        if ($tracksProviderStatus) {
            $emailMessage->setMailerId(mailerId: $messageId);
        } else {
            $emailMessage->setInternalStatus(internalStatus: UserInviteEmailMessage::SENT);
        }

        $this->entityManager->flush();

        if ($tracksProviderStatus) {
            $providerClass = MailerType::MAILJET === $mailerType
                ? MailjetApiTransport::class
                : MandrillApiTransport::class;
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::USER_INVITE_CHECK,
                message: new Message(body: json_encode(value: [
                    'id' => $emailMessage->getId(),
                    'provider' => $providerClass,
                ], flags: \JSON_THROW_ON_ERROR))
            );
        }

        return $delivered;
    }
}
