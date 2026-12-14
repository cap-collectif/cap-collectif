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
            entityManager: $this->createMock(EntityManagerInterface::class),
            repository: $this->createMock(Oauth2SSOConfigurationRepository::class),
            cache: $cache,
            optionsModifier: $this->createMock(OpenIDOptionsModifier::class),
            container: $this->createMock(ContainerInterface::class),
            sessionHandler: $this->createMock(SessionWithJsonHandler::class),
            redisPrefix: 'dev',
            env: 'dev',
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('This command can only be run in the test environment.');

        (new CommandTester(command: $command))->execute(input: ['action' => 'clear']);
    }
}
