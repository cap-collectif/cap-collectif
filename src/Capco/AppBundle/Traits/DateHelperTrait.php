<?php

namespace Capco\AppBundle\Traits;

trait DateHelperTrait
{
    public function extractDate(?\DateTime $datetime): ?string
    {
        return null !== $datetime ? $datetime->format(format: 'Ymd') : null;
    }

    public function getYear(?\DateTime $datetime): ?string
    {
        return null !== $datetime ? $datetime->format(format: 'Y') : null;
    }

    public function getMonth(?\DateTime $datetime): ?string
    {
        return null !== $datetime ? $datetime->format(format: 'm') : null;
    }

    public function getDay(?\DateTime $datetime): ?string
    {
        return null !== $datetime ? $datetime->format(format: 'd') : null;
    }

    public function isSameDate(?\DateTime $dt1, ?\DateTime $dt2): bool
    {
        return $this->extractDate(datetime: $dt1) === $this->extractDate(datetime: $dt2);
    }
}
