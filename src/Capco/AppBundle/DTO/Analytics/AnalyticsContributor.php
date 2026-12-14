<?php

namespace Capco\AppBundle\DTO\Analytics;

use Capco\UserBundle\Entity\User;

class AnalyticsContributor
{
    /**
     * @var AnalyticsContributorContribution[]|iterable
     */
    private iterable $contributions = [];

    public function __construct(
        private readonly User $user
    ) {}

    public function fromEs(array $contributions): self
    {
        $mappedContributions = [];

        foreach ($contributions as $key => $contribution) {
            $mappedContributions[$key] = AnalyticsContributorContribution::fromEs(
                document: $contribution
            );
        }

        $this->contributions = $mappedContributions;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getContributions(?int $first): iterable
    {
        if (null !== $first && $first >= 0) {
            return \array_slice(array: $this->contributions, offset: 0, length: $first);
        }

        return $this->contributions;
    }
}
