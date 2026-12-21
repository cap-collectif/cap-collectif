<?php

namespace Capco\AppBundle\Mailer\Message;

use Capco\AppBundle\Entity\Interfaces\ContributorInterface;

abstract class AbstractExternalMessage extends AbstractMessage
{
    public const FOOTER = 'notification.email.external_footer';

    /**
     * @param array<string, mixed> $subjectVars
     * @param array<string, mixed> $templateVars
     */
    public function __construct(
        string $recipientEmail,
        string $subject,
        array $subjectVars,
        string $template,
        array $templateVars,
        ?ContributorInterface $recipient = null,
        ?string $replyTo = null
    ) {
        parent::__construct(
            recipientEmail: $recipientEmail,
            locale: $recipient ? $recipient->getLocale() : null,
            recipientName: $recipient ? $recipient->getShowName() : null,
            subject: $subject,
            subjectVars: $subjectVars,
            template: $template,
            templateVars: $templateVars,
            senderEmail: null,
            senderName: null,
            replyTo: $replyTo
        );
    }

    /**
     * @return array<string, string>
     */
    public static function getMyFooterVars(
        string $recipientEmail = '',
        string $siteName = '',
        string $siteURL = ''
    ): array {
        return [
            '{to}' => $recipientEmail,
            '{sitename}' => $siteName,
            '{siteUrl}' => $siteURL,
            '{businessUrl}' => 'https://cap-collectif.com',
            '{business}' => 'Cap Collectif',
        ];
    }
}
