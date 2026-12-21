<?php

namespace Capco\AppBundle\Mailer\Message\Opinion;

use Capco\AppBundle\Mailer\Message\AbstractModeratorMessage;
use Capco\AppBundle\Model\ModerableInterface;

final class UpdateOpinionModeratorMessage extends AbstractModeratorMessage
{
    public const SUBJECT = 'notification-subject-modified-proposal';
    public const TEMPLATE = 'notification-content-modified-proposal';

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
            '{updatedDate}' => null === $moderable->getUpdatedAt()
                    ? $moderable->getCreatedAt()->format('d/m/Y')
                    : $moderable->getUpdatedAt()->format('d/m/Y'),
            '{updatedTime}' => null === $moderable->getUpdatedAt()
                    ? $moderable->getCreatedAt()->format('H:i:s')
                    : $moderable->getUpdatedAt()->format('H:i:s'),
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
