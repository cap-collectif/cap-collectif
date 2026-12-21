<?php

namespace Capco\AppBundle\Mailer\Message\Proposal\Analysis;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

class AssessmentPublicationMessage extends AbstractExternalMessage
{
    final public const SUBJECT = 'notification.assessment.title';
    final public const TEMPLATE = '@CapcoMail/Proposal/assessmentPublication.html.twig';
    final public const FOOTER = '';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, null|string>
     */
    public static function getMySubjectVars(Proposal $proposal, array $params): array
    {
        return [
            'supervisorName' => $proposal->getSupervisor()->getUsername(),
            'proposalName' => $proposal->getTitle(),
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
            'siteName' => $params['siteName'],
            'baseUrl' => $params['baseURL'],
            'siteUrl' => $params['baseURL'],
            'projectName' => $proposal->getProject()->getTitle(),
            'proposal' => $proposal,
            'proposalUrl' => $params['proposalUrl'],
            'supervisorUrl' => $params['supervisorUrl'],
            'publicationDate' => $params['publicationDate'],
        ];
    }
}
