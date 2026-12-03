<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Utils\DateHelper;

trait FormatDateTrait
{
    public function getTime(\DateTimeInterface $dateTime): string
    {
        return $dateTime->format('H:i:s');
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
            DateHelper::clearTimeZone($timezone),
            \IntlDateFormatter::GREGORIAN
        );

        $formattedDate = $dateFormatter->format($dateTime);
        if (!\is_string($formattedDate)) {
            throw new \RuntimeException('Cannot format the date.');
        }

        return $formattedDate;
    }
}
