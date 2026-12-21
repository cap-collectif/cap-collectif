<?php

namespace Capco\AppBundle\Mailer\Message;

abstract class AbstractModeratorMessage extends AbstractAdminMessage
{
    final public const FOOTER = 'notification.email.moderator_footer';

    protected $moderationLinks = [];

    /**
     * @param array<string, mixed> $subjectVars
     * @param array<string, mixed> $templateVars
     */
    public function __construct(
        string $recipientEmail,
        string $subject,
        array $subjectVars,
        string $template,
        array $templateVars
    ) {
        parent::__construct(recipientEmail: $recipientEmail, subject: $subject, subjectVars: $subjectVars, template: $template, templateVars: $templateVars);
    }

    public function setModerationLinks(array $moderationLinks): self
    {
        $this->moderationLinks = $moderationLinks;

        return $this;
    }

    public function getTemplateVars(): array
    {
        return array_merge($this->templateVars, $this->moderationLinks);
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
            '{business}' => 'Cap Collectif',
            '{businessUrl}' => 'https://cap-collectif.com/',
            '{siteUrl}' => $siteURL,
        ];
    }
}
