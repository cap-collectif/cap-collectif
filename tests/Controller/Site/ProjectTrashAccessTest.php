<?php

namespace Capco\Tests\Controller\Site;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\IdentityWebTestCase;
use Symfony\Component\HttpFoundation\Request;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Covers public access to a public project's trash page over HTTP.
 */
final class ProjectTrashAccessTest extends IdentityWebTestCase
{
    /** @return array<string, bool> */
    public static function featureFlagOverrides(): array
    {
        return array_replace(parent::featureFlagOverrides(), [Manager::project_trash => true]);
    }

    public function testAnonymousVisitorCanSeePublicProjectTrash(): void
    {
        $form = $this->em->find(className: ProposalForm::class, id: 'proposalForm4');
        self::assertInstanceOf(ProposalForm::class, $form);
        $project = $form->getStep()->getProject();
        $project->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
        $this->em->flush();

        $this->browser->request(method: Request::METHOD_GET, uri: '/projects/' . $project->getSlug() . '/trashed');

        self::assertResponseIsSuccessful();
    }
}
