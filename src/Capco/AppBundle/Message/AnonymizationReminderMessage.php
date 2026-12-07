<?php

namespace Capco\AppBundle\Message;

final class AnonymizationReminderMessage
{
    /** @param list<string> $userIds
     * @param list<string> $participantIds
     */
    public function __construct(
        public readonly array $userIds,
        public readonly array $participantIds,
    ) {}
}
