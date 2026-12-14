<?php

namespace Capco\AppBundle\Mailer;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;
use Capco\AppBundle\Mailer\Exception\MailerLogicException;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\AppBundle\Mailer\Message\AbstractMessage;
use Capco\AppBundle\Mailer\Message\AbstractModeratorMessage;
use Capco\AppBundle\Mailer\Message\EmailingCampaign\AbstractEmailingCampaignMessage;
use Capco\AppBundle\Mailer\Message\Reporting\ReportingCreateMessage;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class MailerFactory
{
    public function __construct(
        protected TranslatorInterface $translator,
        protected SiteParameterResolver $siteParams,
        protected RouterInterface $router,
        protected SenderEmailResolver $senderEmailResolver
    ) {}

    public function createMessage(
        string $type,
        $element,
        array $params,
        ?ContributorInterface $recipient = null,
        ?string $recipientEmail = null,
        ?string $replyTo = null
    ): AbstractMessage {
        $subType = self::getMessageTypeFromClass(class: $type);

        $this->addNameAndURLToParams(params: $params);
        if (AbstractModeratorMessage::class === $subType) {
            $params['translator'] = $this->translator;
        }

        if (null === $recipientEmail) {
            $recipientEmail = $recipient
                ? $recipient->getEmail()
                : $this->siteParams->getValue(key: 'admin.mail.notifications.receive_address');
        }

        $subjectVars = \call_user_func("{$type}::getMySubjectVars", $element, $params);
        $templateVars = \call_user_func("{$type}::getMyTemplateVars", $element, $params);

        /** @var AbstractMessage $message */
        $message = new $type(
            $recipientEmail,
            self::resolveTranslationKey(key: \constant(name: "{$type}::SUBJECT"), vars: $subjectVars),
            $subjectVars,
            self::resolveTranslationKey(key: \constant(name: "{$type}::TEMPLATE"), vars: $templateVars),
            $templateVars,
            $recipient,
            $replyTo
        );

        self::setFooter(message: $message, type: $type, email: $recipientEmail, params: $params);
        $message->setSitename(value: (string) $params['siteName']);
        $message->setSiteUrl(value: (string) $params['siteURL']);

        if (
            AbstractModeratorMessage::class === $subType
            && ReportingCreateMessage::class !== $type
        ) {
            $this->setModerationLinks(message: $message, moderable: $element);
        }

        $this->copyToAdminIfNeeded(message: $message, params: $params);

        return $message;
    }

    protected function setDefaultSender(AbstractMessage $message): void
    {
        $senderEmail = $this->senderEmailResolver->__invoke();
        $senderName = $this->siteParams->getValue(key: 'admin.mail.notifications.send_name');
        $message->setSenderEmail(senderEmail: $senderEmail);
        $message->setSenderName(senderName: $senderName);
    }

    private function addNameAndURLToParams(array &$params): void
    {
        $params['siteName'] = $this->siteParams->getValue(key: 'global.site.fullname');
        $params['siteURL'] = $this->router->generate(
            name: 'app_homepage',
            parameters: ['_locale' => $params['locale']],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
        $params['baseURL'] = $this->router->generate(
            name: 'app_homepage',
            parameters: [],
            referenceType: RouterInterface::ABSOLUTE_URL
        );
    }

    private static function setFooter(
        AbstractMessage $message,
        string $type,
        string $email,
        array $params
    ): void {
        $footer = \constant(name: "{$type}::FOOTER"); // twig or trad key
        $footerVars = \call_user_func(
            "{$type}::getMyFooterVars",
            $email,
            (string) $params['siteName'],
            (string) $params['baseURL']
        );
        $message->setFooterTemplate(footerTemplate: $footer);
        $message->setFooterTemplateVars(footerTemplateVars: $footerVars);
    }

    /**
     * @param array<string, mixed> $vars
     */
    private static function resolveTranslationKey(string $key, array $vars): string
    {
        if (str_ends_with(haystack: $key, needle: '.twig') || !isset($vars['objectType']) || !\is_string(value: $vars['objectType'])) {
            return $key;
        }

        return $key . '.' . strtolower(string: $vars['objectType']);
    }

    private static function getMessageTypeFromClass(string $class): string
    {
        if (\in_array(needle: AbstractModeratorMessage::class, haystack: class_parents(object_or_class: $class))) {
            return AbstractModeratorMessage::class;
        }
        if (\in_array(needle: AbstractExternalMessage::class, haystack: class_parents(object_or_class: $class))) {
            return AbstractExternalMessage::class;
        }
        if (\in_array(needle: AbstractAdminMessage::class, haystack: class_parents(object_or_class: $class))) {
            return AbstractAdminMessage::class;
        }
        if (\in_array(needle: AbstractEmailingCampaignMessage::class, haystack: class_parents(object_or_class: $class))) {
            return AbstractEmailingCampaignMessage::class;
        }

        throw new MailerLogicException(message: sprintf('%s is not an known type of message', $class));
    }

    private function setModerationLinks(AbstractModeratorMessage $message, $moderable): void
    {
        $moderationLinks = [
            '{moderateSexualLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'reporting.status.sexual',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
            '{moderateOffendingLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'reporting.status.offending',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
            '{moderateInfringementLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'infringement-of-rights',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
            '{moderateSpamLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'reporting.status.spam',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
            '{moderateOffTopicLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'reporting.status.off_topic',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
            '{moderateGuidelineViolationLink}' => $this->router->generate(
                name: 'moderate_contribution',
                parameters: [
                    'token' => $moderable->getModerationToken(),
                    'reason' => 'moderation-guideline-violation',
                ],
                referenceType: RouterInterface::ABSOLUTE_URL
            ),
        ];
        $message->setModerationLinks(moderationLinks: $moderationLinks);
    }

    private function copyToAdminIfNeeded(AbstractMessage $message, array $params): void
    {
        if (isset($params['copyToAdmin']) && $params['copyToAdmin']) {
            $message->addBcc(
                bcc: $this->siteParams->getValue(key: 'admin.mail.notifications.receive_address')
            );
        }
    }
}
