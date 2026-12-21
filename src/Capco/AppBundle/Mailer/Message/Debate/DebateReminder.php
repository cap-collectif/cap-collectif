<?php

namespace Capco\AppBundle\Mailer\Message\Debate;

use Capco\AppBundle\Entity\Debate\DebateVoteToken;

class DebateReminder extends DebateLaunch
{
    final public const SUBJECT = 'email-debate-reminder-subject';

    /**
     * @param array<string, mixed> $params
     */
    public static function getMyTemplateVars(DebateVoteToken $voteToken, array $params): array
    {
        return self::filterParams(params: $params) + [
            'username' => $voteToken->getUser()->getDisplayName(),
            'debate' => $voteToken->getDebate(),
            'isReminder' => true,
        ];
    }
}
