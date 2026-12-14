<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Utils\DateHelper;

trait FormatDateTrait
{
    public function getTime(\DateTimeInterface $dateTime): string
    {
        return $dateTime->format(format: 'H:i:s');
    }

    public function getLongDate(
        \DateTimeInterface $dateTime,
        string $locale,
        string $timezone,
        int $format = \IntlDateFormatter::FULL
    ): string {
        $dateFormatter = new \IntlDateFormatter(
            $locale,
            $format,
            \IntlDateFormatter::NONE,
            DateHelper::clearTimeZone(timezone: $timezone),
            \IntlDateFormatter::GREGORIAN
        );

        $formattedDate = $dateFormatter->format(datetime: $dateTime);
        if (!\is_string(value: $formattedDate)) {
            throw new \RuntimeException(message: 'Cannot format the date.');
        }

        return $formattedDate;
    }
}
