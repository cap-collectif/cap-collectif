<?php

namespace Capco\AppBundle\Mailer\Message;

abstract class AbstractAdminMessage extends AbstractMessage
{
    public const FOOTER = 'notification.footer.admin';

    public function __construct(
        string $recipientEmail,
        string $subject,
        array $subjectVars,
        string $template, // twig or trad key
        array $templateVars
    ) {
        parent::__construct(
            recipientEmail: $recipientEmail,
            locale: null, // default locale
            recipientName: null, // no name for admin
            subject: $subject,
            subjectVars: $subjectVars,
            template: $template,
            templateVars: $templateVars
        );
    }

    public static function getMyFooterVars(
        string $recipientEmail = '',
        string $siteName = '',
        string $siteURL = ''
    ): array {
        return [
            'to' => $recipientEmail,
            'sitename' => $siteName,
            'siteUrl' => $siteURL,
        ];
    }
}
