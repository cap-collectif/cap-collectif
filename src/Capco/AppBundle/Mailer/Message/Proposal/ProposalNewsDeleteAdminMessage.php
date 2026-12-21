<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class ProposalNewsDeleteAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.proposal_activity.delete.subject';
    public const TEMPLATE = '@CapcoMail/Proposal/notifyProposalNewsAdmin.html.twig';
    public const FOOTER = '';

    public static function getMyTemplateVars($element, array $params): array
    {
        return [
            'postAuthor' => self::escape(string: $params['postAuthor']),
            'proposalName' => self::escape(string: $params['proposalName']),
            'projectName' => self::escape(string: $params['projectName']),
            'bodyTrad' => 'notification.contribution_activity.delete.body',
            'titleTrad' => 'notification.proposal_activity.delete.subject',
            'postURL' => null,
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
        ];
    }

    /**
     * @param mixed $element
     *
     * @return array{projectName: string}
     */
    public static function getMySubjectVars($element, array $params): array
    {
        return [
            'projectName' => self::escape(string: $params['projectName']),
        ];
    }
}
