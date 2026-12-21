<?php

namespace Capco\AppBundle\Traits;

trait DateHelperTrait
{
    public function extractDate(?\DateTime $datetime): ?string
    {
        return $datetime?->format(format: 'Ymd');
    }

    public function getYear(?\DateTime $datetime): ?string
    {
        return $datetime?->format(format: 'Y');
    }

    public function getMonth(?\DateTime $datetime): ?string
    {
        return $datetime?->format(format: 'm');
    }

    public function getDay(?\DateTime $datetime): ?string
    {
        return $datetime?->format(format: 'd');
    }

    public function isSameDate(?\DateTime $dt1, ?\DateTime $dt2): bool
    {
        return $this->extractDate(datetime: $dt1) === $this->extractDate(datetime: $dt2);
    }
}
