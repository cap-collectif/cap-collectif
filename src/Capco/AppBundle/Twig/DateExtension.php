<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class DateExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter(name: 'date_diff', callable: $this->getDatesDiff(...)),
            new TwigFilter(name: 'has_significant_diff', callable: $this->hasSignificantDiff(...)),
        ];
    }

    public function getDatesDiff($firstDate, $secondDate, $absolute = true)
    {
        return $this->getDiffInSeconds(firstDate: $firstDate, secondDate: $secondDate, absolute: $absolute);
    }

    public function hasSignificantDiff($firstDate, $secondDate, $maxDiff = 60): bool
    {
        $diff = $this->getDiffInSeconds(firstDate: $firstDate, secondDate: $secondDate, absolute: true);

        return $diff > $maxDiff;
    }

    protected function getDiffInSeconds(
        \DateTime $firstDate,
        \DateTime $secondDate,
        $absolute = false
    ) {
        $diff = $firstDate->getTimestamp() - $secondDate->getTimestamp();

        return $absolute ? abs(num: $diff) : $diff;
    }
}
