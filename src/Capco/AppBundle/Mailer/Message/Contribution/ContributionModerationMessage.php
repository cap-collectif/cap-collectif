<?php

namespace Capco\AppBundle\Mailer\Message\Contribution;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;
use Capco\AppBundle\Model\Contribution;
use Capco\AppBundle\Repository\ProposalRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class ContributionModerationMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'moderation.notification.subject';
    public const TEMPLATE = '@CapcoMail/notifyModeration.html.twig';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Contribution $contribution, array $params): array
    {
        $objectType = $contribution instanceof Proposal
            ? $contribution->getProposalForm()->getObjectType()
            : null;

        return [
            'contribution' => $contribution,
            'trashUrl' => $params['trashURL'],
            'objectType' => $objectType,
            'username' => $contribution->getAuthor()->getUsername(),
            'baseUrl' => $params['baseURL'],
            'siteName' => $params['siteName'],
            'siteUrl' => $params['siteURL'],
            'platformName' => $params['platformName'],
            'moderationReason' => $params['moderationReason'] ?? $contribution->getTrashedReason(),
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array{objectType: string}|array{}
     */
    public static function getMySubjectVars(Contribution $contribution, array $params): array
    {
        if (!$contribution instanceof Proposal) {
            return [];
        }

        return ['objectType' => $contribution->getProposalForm()->getObjectType()];
    }

    /** @return array<string, mixed> */
    public static function mockData(ContainerInterface $container): array
    {
        $contribution = $container->get(id: ProposalRepository::class)->find('proposal1');

        return [
            'contribution' => $contribution,
            'trashUrl' => null,
            'username' => $contribution->getAuthor()->getUsername(),
            'baseUrl' => 'https://capco.dev',
            'siteName' => 'Cap Collectif',
            'siteUrl' => 'https://capco.dev',
            'platformName' => 'Cap Collectif',
            'template' => self::TEMPLATE,
            'user_locale' => 'fr_FR',
        ];
    }
}
