<?php

namespace Capco\AppBundle\Mailer\Message\Opinion;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Mailer\Message\AbstractExternalMessage;

final class TrashedOpinionAuthorMessage extends AbstractExternalMessage
{
    public const SUBJECT = 'notification-subject-proposal-in-the-trash';
    public const TEMPLATE = 'notification-content-proposal-in-the-trash';

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    public static function getMyTemplateVars(Opinion $opinion, array $params): array
    {
        return [
            '{trashedReason}' => self::escape(string: $opinion->getTrashedReason()),
            '{title}' => self::escape(string: $opinion->getTitle()),
            '{body}' => self::escape(string: self::cleanHtml(string: $opinion->getBody())),
            '{trashedDate}' => $opinion->getTrashedAt()->format(format: 'd/m/Y'),
            '{trashedTime}' => $opinion->getTrashedAt()->format(format: 'H:i:s'),
            '{opinionLink}' => $params['elementURL'],
        ];
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return non-empty-array<string, string>
     */
    public static function getMySubjectVars(Opinion $opinion, array $params): array
    {
        return [
            '{title}' => self::escape(string: $opinion->getTitle()),
        ];
    }
}
