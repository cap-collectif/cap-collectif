<?php

declare(strict_types=1);

namespace Capco\Tests\Security;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;

/** @internal */
final class ProposalFirstVisibleRefusalTest extends AuthorizationTestCase
{
    public function testUnpublishedProposalWithoutAuthorIsNotVisibleAnonymously(): void
    {
        $proposal = new Proposal();
        $this->attachProposalToProject(proposal: $proposal, project: new Project());

        self::assertNull($proposal->getAuthor());
        self::assertFalse($proposal->isPublished());
        self::assertFalse($proposal->viewerCanSee(viewer: null));
    }

    public function testFirstVisibleRefusalIsPublicOnlyOnPublicSteps(): void
    {
        $proposal = (new Proposal())
            ->setAuthor(author: new User())
            ->setRequiresPriorModeration(requiresPriorModeration: true)
            ->setModeratedAt(moderatedAt: new \DateTime())
            ->setTrashedStatus(status: Trashable::STATUS_VISIBLE)
        ;
        $project = new Project();
        $this->attachProposalToProject(proposal: $proposal, project: $project);

        self::assertTrue($proposal->viewerCanSee(null));
        self::assertTrue($proposal->viewerCanSee(new User()));
        $proposal->getStep()->setPrivate(true);
        self::assertFalse($proposal->viewerCanSee(null));
        $proposal->getStep()->setPrivate(false);
        $project->setVisibility(visibility: 1);
        self::assertFalse($proposal->viewerCanSee(null));
        $project->setVisibility(visibility: 2);
        $proposal->setTrashedStatus(Trashable::STATUS_INVISIBLE);
        self::assertFalse($proposal->viewerCanSee(null));
        $proposal->setTrashedStatus(Trashable::STATUS_VISIBLE)->setModeratedAt(null);
        self::assertFalse($proposal->viewerCanSee(null));
        $proposal->setModeratedAt(new \DateTime())->setIsArchived(true);
        self::assertFalse($proposal->viewerCanSee(null));
    }
}
