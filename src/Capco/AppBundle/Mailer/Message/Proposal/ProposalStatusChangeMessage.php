<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\AppBundle\Utils\DateHelper;

final class ProposalStatusChangeMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'contribution-notifier-new-status';
    public const TEMPLATE = '@CapcoMail/Proposal/notifyProposalAuthorStatusChange.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, string>
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            '{proposalTitle}' => self::escape(string: $proposal->getTitle()),
            '{proposalStatus}' => self::escape(string: $proposal->lastStatus()->getName()),
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Proposal $proposal, array $params): array
    {
        $fmt = new \IntlDateFormatter(
            $params['locale'],
            \IntlDateFormatter::FULL,
            \IntlDateFormatter::NONE,
            DateHelper::clearTimeZone(timezone: $params['timezone']),
            \IntlDateFormatter::GREGORIAN
        );

        return [
            'projectTitle' => $proposal->getProject() ? $proposal->getProject()->getTitle() : '',
            'proposalTitle' => $proposal->getTitle(),
            'proposalStatus' => $proposal->lastStatus()->getName(),
            'proposalUrl' => $params['proposalURL'],
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'siteUrl' => $params['siteURL'],
            'titleLayout' => '@CapcoMail/Proposal/titleLayout.html.twig',
            'time' => $params['date']->format('H:i:s'),
            'proposalDate' => datefmt_format(formatter: $fmt, datetime: $params['date']->getTimestamp()),
            'tableStyle' => 'background-color:rgba(0,0,0, 0.6); border-radius: 4px 4px 0 0;',
            'additionalFooter' => true,
        ];
    }

    /**
     * @return non-empty-array<string, string>
     */
    public function getFooterVars(): array
    {
        return [
            '%to%' => $this->getRecipient(key: 0)
                ? self::escape(string: $this->getRecipient(key: 0)->getEmailAddress())
                : '',
            '%sitename%' => $this->getSitename(),
            '%siteUrl%' => $this->getSiteUrl(),
        ];
    }

    public function getFooterTemplate(): string
    {
        return self::FOOTER;
    }
}
