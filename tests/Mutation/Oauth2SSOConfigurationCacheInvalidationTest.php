<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\SSO\Oauth2SSOConfiguration;
use Capco\AppBundle\Form\Oauth2SSOConfigurationFormType;
use Capco\AppBundle\GraphQL\Mutation\CreateOauth2SSOConfigurationMutation;
use Capco\AppBundle\GraphQL\Mutation\DeleteSSOConfigurationMutation;
use Capco\AppBundle\GraphQL\Mutation\ToggleSSOConfigurationStatusMutation;
use Capco\AppBundle\GraphQL\Mutation\UpdateOauth2SSOConfigurationMutation;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\AppBundle\Repository\Oauth2SSOConfigurationRepository;
use Capco\UserBundle\OpenID\OpenIDOptionsModifier;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the cache-invalidation contract of direct OAuth2 configuration mutations.
 */
final class Oauth2SSOConfigurationCacheInvalidationTest extends TestCase
{
    private const CACHE_KEY = 'SSOConfiguration - test - openid';

    public function testOpenIdCacheKeysAreScopedByEnvironment(): void
    {
        self::assertSame(self::CACHE_KEY, OpenIDOptionsModifier::getCacheKey(environment: 'test'));
        self::assertSame('SSOConfiguration - dev - openid', OpenIDOptionsModifier::getCacheKey(environment: 'dev'));
        self::assertNotSame(OpenIDOptionsModifier::getCacheKey(environment: 'dev'), OpenIDOptionsModifier::getCacheKey(environment: 'test'));
    }

    public function testCreatingAnOauth2ConfigurationInvalidatesOpenIdOptions(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $form = $this->createMock(FormInterface::class);
        $cache = $this->createMock(RedisCache::class);

        $formFactory->expects(self::once())
            ->method('create')
            ->with(Oauth2SSOConfigurationFormType::class, self::isInstanceOf(Oauth2SSOConfiguration::class))
            ->willReturn($form)
        ;
        $form->expects(self::once())->method('submit')->with([], false);
        $form->expects(self::once())->method('isValid')->willReturn(true);
        $em->expects(self::once())->method('persist')->with(self::isInstanceOf(Oauth2SSOConfiguration::class));
        $em->expects(self::once())->method('flush');
        $cache->expects(self::once())->method('deleteItem')->with(self::CACHE_KEY);

        $mutation = new CreateOauth2SSOConfigurationMutation(
            em: $em,
            formFactory: $formFactory,
            logger: $this->createMock(LoggerInterface::class),
            cache: $cache,
            env: 'test',
        );

        $result = $mutation(input: new Argument(rawArguments: ['input' => []]));

        self::assertInstanceOf(Oauth2SSOConfiguration::class, $result['ssoConfiguration']);
    }

    public function testDeletingAnOauth2ConfigurationInvalidatesOpenIdOptions(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(AbstractSSOConfigurationRepository::class);
        $cache = $this->createMock(RedisCache::class);
        $configuration = new Oauth2SSOConfiguration();
        $id = 'oauth2-configuration';
        $globalId = base64_encode(string: 'Oauth2SSOConfiguration:' . $id);

        $repository->expects(self::once())->method('find')->with($id)->willReturn($configuration);
        $em->expects(self::once())->method('remove')->with($configuration);
        $em->expects(self::once())->method('flush');
        $cache->expects(self::once())->method('deleteItem')->with(self::CACHE_KEY);

        $mutation = new DeleteSSOConfigurationMutation(
            em: $em,
            repository: $repository,
            logger: $this->createMock(LoggerInterface::class),
            cache: $cache,
            env: 'test',
        );

        $result = $mutation(input: new Argument(rawArguments: ['input' => ['id' => $globalId]]));

        self::assertSame($globalId, $result['deletedSsoConfigurationId']);
        self::assertSame([], $result['userErrors']);
    }

    public function testUpdatingAnOauth2ConfigurationInvalidatesOpenIdOptions(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $formFactory = $this->createMock(FormFactoryInterface::class);
        $form = $this->createMock(FormInterface::class);
        $repository = $this->createMock(Oauth2SSOConfigurationRepository::class);
        $cache = $this->createMock(RedisCache::class);
        $configuration = new Oauth2SSOConfiguration();
        $id = 'oauth2-configuration';
        $globalId = base64_encode(string: 'Oauth2SSOConfiguration:' . $id);

        $repository->expects(self::once())->method('find')->with($id)->willReturn($configuration);
        $formFactory->expects(self::once())
            ->method('create')
            ->with(Oauth2SSOConfigurationFormType::class, $configuration)
            ->willReturn($form)
        ;
        $form->expects(self::once())->method('submit')->with([], false);
        $form->expects(self::once())->method('isValid')->willReturn(true);
        $em->expects(self::once())->method('flush');
        $cache->expects(self::once())->method('deleteItem')->with(self::CACHE_KEY);

        $mutation = new UpdateOauth2SSOConfigurationMutation(em: $em, formFactory: $formFactory, repository: $repository, cache: $cache, env: 'test');

        $result = $mutation(input: new Argument(rawArguments: ['input' => ['id' => $globalId]]));

        self::assertSame($configuration, $result['ssoConfiguration']);
    }

    public function testTogglingAnOauth2ConfigurationInvalidatesOpenIdOptions(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $repository = $this->createMock(AbstractSSOConfigurationRepository::class);
        $cache = $this->createMock(RedisCache::class);
        $configuration = new Oauth2SSOConfiguration();
        $id = 'oauth2-configuration';
        $globalId = base64_encode(string: 'Oauth2SSOConfiguration:' . $id);

        $repository->expects(self::once())->method('find')->with($id)->willReturn($configuration);
        $em->expects(self::once())->method('flush');
        $cache->expects(self::once())->method('deleteItem')->with(self::CACHE_KEY);

        $mutation = new ToggleSSOConfigurationStatusMutation(em: $em, repository: $repository, cache: $cache, env: 'test');

        $result = $mutation(input: new Argument(rawArguments: ['input' => ['ssoConfigurationId' => $globalId]]));

        self::assertFalse($configuration->isEnabled());
        self::assertSame($configuration, $result['ssoConfiguration']);
    }
}
