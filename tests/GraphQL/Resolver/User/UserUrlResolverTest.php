<?php

namespace Capco\Tests\GraphQL\Resolver\User;

use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class UserUrlResolverTest extends TestCase
{
    /**
     * @phpunit-status compliant
     *
     * @phpunit-reason Checks the public empty-slug result without HTTP, persistence or domain entity mocks.
     */
    public function testGetBySlugReturnsNullForEmptySlug(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->never())->method('generate');

        $resolver = new UserUrlResolver(router: $router);

        $this->assertNull($resolver->getBySlug(slug: ''));
    }

    /**
     * @phpunit-status non-compliant
     *
     * @phpunit-reason Calls the resolver directly instead of proving the exposed GraphQL contract through
     * HTTP.
     */
    public function testGetBySlugGeneratesAbsoluteProfileUrl(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->once())
            ->method('generate')
            ->with(
                'capco_user_profile_show_all',
                ['slug' => 'jane-doe'],
                UrlGeneratorInterface::ABSOLUTE_URL
            )
            ->willReturn('https://capco.test/profile/jane-doe')
        ;

        $resolver = new UserUrlResolver(router: $router);

        $this->assertSame('https://capco.test/profile/jane-doe', $resolver->getBySlug(slug: 'jane-doe'));
    }
}
