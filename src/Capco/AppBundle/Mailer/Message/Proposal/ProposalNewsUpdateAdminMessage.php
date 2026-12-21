<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;

final class ProposalNewsUpdateAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'notification.proposal_activity.update.subject';
    public const TEMPLATE = '@CapcoMail/Proposal/notifyProposalNewsAdmin.html.twig';
    public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Post $post, array $params): array
    {
        $proposal = $post->getProposals()->first();

        return [
            'postAuthor' => self::escape(
                string: $post
                    ->getAuthorsObject()
                    ->first()
                    ->getDisplayName()
            ),
            'proposalName' => self::escape(string: $proposal->getTitle()),
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'postURL' => $params['postURL'],
            'projectName' => self::escape(
                string: $proposal
                    ->getProposalForm()
                    ->getStep()
                    ->getProject()
                    ->getTitle()
            ),
            'bodyTrad' => 'notification.contribution_activity.update.body',
            'titleTrad' => 'notification.proposal_activity.update.subject',
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{projectName: string}
     */
    public static function getMySubjectVars(Post $post, array $params): array
    {
        $proposal = $post->getProposals()->first();

        return [
            'projectName' => self::escape(
                string: $proposal
                    ->getProposalForm()
                    ->getStep()
                    ->getProject()
                    ->getTitle()
            ),
        ];
    }

    /**
     * @return array{}
     */
    public static function getMyFooterVars(
        string $recipientEmail = '',
        string $siteName = '',
        string $siteURL = ''
    ): array {
        return [];
    }
}
