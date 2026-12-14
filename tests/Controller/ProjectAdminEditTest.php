<?php

declare(strict_types=1);

namespace Capco\Tests\Controller;

use Capco\AppBundle\Entity\Project;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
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
 * @phpunit-reason Covers the real Sonata project edit route and its shared layout variables.
 */
final class ProjectAdminEditTest extends IdentityWebTestCase
{
    public function testAdministratorCanRenderProjectEditPage(): void
    {
        $administrator = $this->em->find(className: User::class, id: 'userAdmin');
        $project = $this->em->find(className: Project::class, id: 'project1');

        self::assertInstanceOf(User::class, $administrator);
        self::assertInstanceOf(Project::class, $project);

        $this->browser->loginUser(user: $administrator);
        $this->browser->request(method: Request::METHOD_GET, uri: '/admin/capco/app/project/' . $project->getId() . '/edit');

        self::assertResponseIsSuccessful();
    }
}
