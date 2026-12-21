<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ProposalArchivedUnitTime;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ProposalArchiveLimitDateResolver implements QueryInterface
{
    public function __invoke(Proposal $proposal, CollectStep|SelectionStep|null $step = null): ?\DateTime
    {
        $config = $proposal->getArchivableStepConfig(step: $step);

        if (null === $config || null === $config['startDate']) {
            return null;
        }

        ['step' => $step, 'startDate' => $startDate] = $config;

        if (false === $step instanceof CollectStep && false === $step instanceof SelectionStep) {
            throw new \Exception(message: 'Step should be either CollectStep or SelectionStep');
        }

        $units = [
            ProposalArchivedUnitTime::MONTHS => 'month',
            ProposalArchivedUnitTime::DAYS => 'day',
        ];

        $unit = $units[$step->getProposalArchivedUnitTime()];

        /** @var \DateTime $dateLimit */
        $dateLimit = clone $startDate;
        // we reset the time to 00:00:00 and add one day so the limit date in the front end is matching the cron's
        $dateLimit->setTime(hour: 0, minute: 0, second: 0);
        $dateLimit->modify(modifier: '+1 day');

        $dateLimit->modify(modifier: "+{$step->getProposalArchivedTime()} {$unit}");

        return $dateLimit;
    }
}
