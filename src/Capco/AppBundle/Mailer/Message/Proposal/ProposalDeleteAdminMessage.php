<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class ProposalDeleteAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.contribution.delete.subject';
    public const TEMPLATE = 'notification.contribution.delete.body';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Proposal $proposal, array $params): array
    {
        return [
            'userUrl' => $params['authorURL'],
            'username' => self::escape(string: $proposal->getAuthor()->getDisplayName()),
            'proposal' => self::escape(string: $proposal->getTitle()),
            'date' => $proposal->getCreatedAt()->format(format: 'd/m/Y'),
            'time' => $proposal->getCreatedAt()->format(format: 'H:i:s'),
            'proposalExcerpt' => self::escape(string: $proposal->getBodyTextExcerpt()),
            'proposalUrl' => $params['proposalURL'],
            'proposalUrlBack' => $params['adminURL'],
            'objectType' => $proposal->getProposalForm()->getObjectType(),
            'project' => self::escape(
                string: $proposal
                    ->getProposalForm()
                    ->getStep()
                    ->getProject()
                    ->getTitle()
            ),
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{username: string, project: string}
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            'username' => self::escape(string: $proposal->getAuthor()->getDisplayName()),
            'project' => self::escape(
                string: $proposal
                    ->getProposalForm()
                    ->getStep()
                    ->getProject()
                    ->getTitle()
            ),
        ];
    }
}
