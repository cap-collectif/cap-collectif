<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Twig\DevUsersRuntime;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the public banner data with real accounts and isolated requests.
 */
final class DevUsersRuntimeTest extends TestCase
{
    /** @dataProvider visibleEnvironments */
    public function testBannerProvidesLoginDetailsInRoleOrder(string $environment, string $host): void
    {
        $runtime = $this->runtime(environment: $environment, host: $host);
        $accounts = require \dirname(path: __DIR__, levels: 2) . '/fixtures/Dev/Accounts.php';

        $users = $runtime->getDevUsers();

        self::assertSame($accounts['user1']['email'], $users['user1']['email']);
        self::assertSame($accounts['user1']['plainPassword'], $users['user1']['password']);
        self::assertSame('super_admin', $users['user1']['role']);
        self::assertSame('admin', $users['user4']['role']);
        self::assertSame('user', $users['user5']['role']);
        self::assertSame(
            ['super_admin', 'admin', 'project_admin', 'mediator', 'user'],
            array_values(array: array_unique(array: array_column(array: $users, column_key: 'role'))),
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function visibleEnvironments(): iterable
    {
        yield 'development' => ['dev', 'capco.dev'];

        yield 'test' => ['test', 'capco.test'];

        yield 'QA host' => ['prod', 'qa-21121.qa.cap-collectif.com'];
    }

    /** @dataProvider hiddenEnvironments */
    public function testProductionDoesNotExposeCredentialsOutsideQa(?string $host): void
    {
        $runtime = $this->runtime(environment: 'prod', host: $host);
        self::assertSame([], $runtime->getDevUsers());
    }

    /** @return iterable<string, array{?string}> */
    public static function hiddenEnvironments(): iterable
    {
        yield 'no request' => [null];

        yield 'production' => ['platform.example.org'];

        yield 'misleading suffix' => ['site.qa.cap-collectif.com.example.org'];
    }

    private function runtime(string $environment, ?string $host): DevUsersRuntime
    {
        $requests = new RequestStack();
        if (null !== $host) {
            $requests->push(request: Request::create(uri: 'https://' . $host));
        }

        return new DevUsersRuntime(projectDir: \dirname(path: __DIR__, levels: 2), environment: $environment, requestStack: $requests);
    }
}
