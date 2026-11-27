<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Command\PrepareOpenIdTestConfigurationCommand;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Capco\UserBundle\Security\SessionWithJsonHandler;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * @internal
 *
 * @coversNothing
 */
final class PrepareOpenIdTestConfigurationCommandTest extends TestCase
{
    public function testRefusesToRunOutsideTheTestEnvironment(): void
    {
        $cache = $this->createMock(RedisCache::class);
        $cache->expects(self::never())->method('deleteItem');

        $command = new PrepareOpenIdTestConfigurationCommand(
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(Oauth2SSOConfigurationRepository::class),
            $cache,
            $this->createMock(OpenIDOptionsModifier::class),
            $this->createMock(ContainerInterface::class),
            $this->createMock(SessionWithJsonHandler::class),
            'dev',
            'dev',
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('This command can only be run in the test environment.');

        (new CommandTester($command))->execute(['action' => 'clear']);
    }
}
