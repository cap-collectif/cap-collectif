<?php

namespace Capco\AppBundle\Command\Service;

use Symfony\Contracts\Translation\TranslatorInterface;

class CronTimeInterval
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {}

    public function getRemainingCronExecutionTime(int $cronTriggerMinute = 0, string $datetime = 'now'): string
    {
        $currentTime = new \DateTime(datetime: $datetime);
        $currentMinute = (int) $currentTime->format(format: 'i');
        $currentHour = (int) $currentTime->format(format: 'H');

        if ($currentMinute < $cronTriggerMinute) {
            $nextCronExecutionTime = (clone $currentTime)->setTime(hour: $currentHour, minute: $cronTriggerMinute);
        } else {
            $nextCronExecutionTime = (clone $currentTime)->modify(modifier: '+1 hour')->setTime(hour: $currentHour + 1, minute: $cronTriggerMinute);
            if (24 === $currentHour + 1) {
                $nextCronExecutionTime->modify(modifier: 'tomorrow')->setTime(hour: 0, minute: $cronTriggerMinute);
            }
        }

        $timeDifference = $currentTime->diff(targetObject: $nextCronExecutionTime);
        $remainingMinutes = $timeDifference->format(format: '%i');

        if ('0' === $remainingMinutes) {
            return $this->translator->trans(id: 'cron_time_remaining_after_trigger');
        }

        return $this->translator->trans(id: 'cron_time_remaining', parameters: [
            'remainingMinutes' => $remainingMinutes,
            'plural' => $remainingMinutes > 1 ? 's' : '',
        ]);
    }
}
