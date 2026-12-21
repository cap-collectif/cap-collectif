<?php

namespace Capco\AppBundle\Mailer\Message\EmailingCampaign;

use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Mailer\Message\AbstractMessage;

class AbstractEmailingCampaignMessage extends AbstractMessage
{
    final public const TEMPLATE = '@CapcoMail/campaign.html.twig';

    /**
     * @param array<string, mixed> $params
     */
    public function __construct(
        string $recipientEmail,
        EmailingCampaign $emailingCampaign,
        array $params
    ) {
        $params['content'] = $emailingCampaign->getContent();
        parent::__construct(
            recipientEmail: $recipientEmail,
            locale: null,
            recipientName: null,
            subject: $emailingCampaign->getObject(),
            subjectVars: [],
            template: self::TEMPLATE,
            templateVars: $params,
            senderEmail: $emailingCampaign->getSenderEmail(),
            senderName: $emailingCampaign->getSenderName(),
            replyTo: $emailingCampaign->getSenderEmail(),
            footerTemplate: null,
            footerTemplateVars: []
        );
    }
}
