<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class ProposalCreateAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.proposal.create.subject';
    public const TEMPLATE = 'notification.contribution.create.body';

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
            'date' => $proposal->getPublishedAt()->format(format: 'd/m/Y'),
            'time' => $proposal->getPublishedAt()->format(format: 'H:i:s'),
            'proposalSummary' => $params['proposalSummary'],
            'proposalDescription' => $proposal->getBodyTextExcerpt(nb: 140),
            'proposalUrl' => $params['proposalURL'],
            'proposalUrlBack' => $params['adminURL'],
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
     * @return array{username: string, objectType: string, project: string}
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            'username' => self::escape(string: $proposal->getAuthor()->getDisplayName()),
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
}
