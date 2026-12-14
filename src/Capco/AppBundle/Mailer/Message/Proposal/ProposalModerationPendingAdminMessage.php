<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractAdminMessage;
use Capco\AppBundle\Repository\ProposalRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class ProposalModerationPendingAdminMessage extends AbstractAdminMessage
{
    public const SUBJECT = 'admin.proposal.moderation.pending.subject';
    public const TEMPLATE = '@CapcoMail/Proposal/notifyModerationPendingAdmin.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Proposal $proposal, array $params): array
    {
        return [
            'proposal' => $proposal,
            'proposalUrl' => $params['proposalURL'],
            'adminUrl' => $params['adminURL'],
            'objectType' => $proposal->getProposalForm()->getObjectType(),
            'username' => $proposal->getAuthor()->getDisplayName(),
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'siteUrl' => $params['siteURL'],
            'platformName' => $params['platformName'],
            'timezone' => $params['timezone'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            'objectType' => $proposal->getProposalForm()->getObjectType(),
            'project' => self::escape(string: $proposal->getStep()->getProject()->getTitle()),
        ];
    }

    /** @return array<string, mixed> */
    public static function mockData(ContainerInterface $container): array
    {
        $proposal = $container->get(id: ProposalRepository::class)->find('proposal1');

        return [
            'proposal' => $proposal,
            'proposalUrl' => 'https://capco.dev/proposal',
            'adminUrl' => 'https://capco.dev/admin/proposal',
            'username' => $proposal->getAuthor()->getDisplayName(),
            'baseUrl' => 'https://capco.dev',
            'siteName' => 'Cap Collectif',
            'siteUrl' => 'https://capco.dev',
            'platformName' => 'Cap Collectif',
            'timezone' => $proposal->getCreatedAt()->getTimezone(),
            'template' => self::TEMPLATE,
            'user_locale' => 'fr_FR',
        ];
    }
}
