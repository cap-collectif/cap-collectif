<?php

namespace Capco\AppBundle\Mailer\Message\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\AppBundle\Repository\ProposalRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class ProposalModerationPublicationMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'admin.proposal.moderation.publication.subject';
    public const TEMPLATE = '@CapcoMail/Proposal/notifyModerationPublication.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            '{proposalTitle}' => self::escape(string: $proposal->getTitle()),
            'objectType' => $proposal->getProposalForm()->getObjectType(),
        ];
    }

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
            'objectType' => $proposal->getProposalForm()->getObjectType(),
            'username' => $proposal->getAuthor()->getDisplayName(),
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'siteUrl' => $params['siteURL'],
            'platformName' => $params['platformName'],
        ];
    }

    /** @return array<string, mixed> */
    public static function mockData(ContainerInterface $container): array
    {
        $proposal = $container->get(id: ProposalRepository::class)->find('proposal1');

        return [
            'proposal' => $proposal,
            'proposalUrl' => 'https://capco.dev/proposal',
            'username' => $proposal->getAuthor()->getDisplayName(),
            'baseUrl' => 'https://capco.dev',
            'siteName' => 'Cap Collectif',
            'siteUrl' => 'https://capco.dev',
            'platformName' => 'Cap Collectif',
            'template' => self::TEMPLATE,
            'user_locale' => 'fr_FR',
        ];
    }
}
