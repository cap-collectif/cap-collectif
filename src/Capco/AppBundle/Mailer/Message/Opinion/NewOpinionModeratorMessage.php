<?php

namespace Capco\AppBundle\Mailer\Message\Opinion;

use Capco\AppBundle\Mailer\Message\AbstractModeratorMessage;
use Capco\AppBundle\Model\ModerableInterface;

final class NewOpinionModeratorMessage extends AbstractModeratorMessage
{
    public const SUBJECT = 'notification-subject-new-proposal';
    public const TEMPLATE = 'notification-content-new-proposal';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(ModerableInterface $moderable, array $params): array
    {
        return [
            '{title}' => self::escape(string: $moderable->getTitle()),
            '{body}' => self::escape(string: self::cleanHtml(string: $moderable->getBody())),
            '{createdDate}' => $moderable->getCreatedAt()->format('d/m/Y'),
            '{createdTime}' => $moderable->getCreatedAt()->format('H:i:s'),
            '{authorName}' => self::escape(string: $moderable->getAuthor()->getUsername()),
            '{authorLink}' => $params['authorURL'],
            '{opinionLink}' => $params['moderableURL'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, string>
     */
    public static function getMySubjectVars(ModerableInterface $moderable, array $params): array
    {
        return [
            '{proposalTitle}' => self::escape(string: $moderable->getTitle()),
            '{authorName}' => self::escape(string: $moderable->getAuthor()->getUsername()),
        ];
    }
}
