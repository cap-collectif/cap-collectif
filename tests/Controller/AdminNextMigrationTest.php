<?php

declare(strict_types=1);

namespace Capco\Tests\Controller;

use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies legacy reporting links and proposal navigation over HTTP.
 */
final class AdminNextMigrationTest extends IdentityWebTestCase
{
    public function testLegacyReportingLinkRedirectsToTheSameReport(): void
    {
        $this->loginAsAdmin();

        $this->browser->request(method: 'GET', uri: '/admin/capco/app/reporting/2/show');

        self::assertResponseRedirects(expectedLocation: '/admin-next/reporting?id=2', expectedCode: 302);
    }

    public function testProposalEditHeaderLinksToTheAdminNextList(): void
    {
        $this->loginAsAdmin();

        $this->browser->request(method: 'GET', uri: '/admin/capco/app/proposal/proposal1/edit');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(selector: 'a.sonata-action-element[href="/admin-next/proposals"]');
    }

    private function loginAsAdmin(): void
    {
        $admin = $this->em->find(className: User::class, id: 'userAdmin');
        self::assertInstanceOf(User::class, $admin);
        $this->browser->loginUser(user: $admin, firewallContext: 'main');
    }
}
