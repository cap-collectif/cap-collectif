<?php

namespace Capco\Tests\GraphQL\Resolver\User;

use Capco\AppBundle\GraphQL\Resolver\User\UserShowUrlBySlugResolver;
use Capco\Tests\IdentityWebTestCase;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class UserShowUrlBySlugResolverTest extends IdentityWebTestCase
{
    public function testTheGeneratedProfileLinkAddressesTheRequestedAccount(): void
    {
        $user = $this->account();
        $this->setFeature(feature: 'server_side_rendering', enabled: false);
        $url = self::getContainer()->get(id: UserShowUrlBySlugResolver::class)($user->getSlug());
        $this->browser->request(method: 'GET', uri: $url);
        self::assertSame(200, $this->browser->getResponse()->getStatusCode());
        self::assertStringContainsString($user->getUsername(), (string) $this->browser->getResponse()->getContent());
    }
}
