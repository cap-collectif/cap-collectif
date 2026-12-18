<?php

declare(strict_types=1);

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

final class HomepageMapMarkerResolver implements QueryInterface
{
    public function __construct(private readonly ProjectAddressResolver $addressResolver) {}

    public function __invoke(Project $project, ?User $viewer): ?Project
    {
        if (!$project->canDisplay(user: $viewer)) {
            return null;
        }

        $address = ($this->addressResolver)(proposal: $project);

        return $address && is_finite(num: $address->getLat()) && is_finite(num: $address->getLng()) ? $project : null;
    }
}
