<?php

namespace Capco\AppBundle\GraphQL\Resolver\Reportable;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\Model\ReportableInterface;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ReportableViewerCanReportResolver implements QueryInterface
{
    use ResolverTrait;

    public function __invoke(ReportableInterface $reportable, ?User $viewer = null): bool
    {
        $viewer = $this->preventNullableViewer(viewer: $viewer);
        $viewerDidReport = $reportable->userDidReport(user: $viewer);
        $isViewerAuthor = $reportable->isUserAuthor(user: $viewer);

        return !$viewer->isAdmin() && !$viewerDidReport && !$isViewerAuthor;
    }
}
