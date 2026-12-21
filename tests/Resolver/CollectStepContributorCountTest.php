<?php

namespace Capco\Tests\Resolver;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginatedResult;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\GraphQL\DataLoader\Step\CollectStep\CollectStepContributorCountDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Step\CollectStepContributorCountResolver;
use Capco\AppBundle\Search\UserSearch;
use Capco\UserBundle\Entity\User;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Stopwatch\Stopwatch;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the count helper and shared cache with real visibility rules; stubs only Elasticsearch.
 */
class CollectStepContributorCountTest extends KernelTestCase
{
    public function testRestrictedCountsCheckAccessBeforeReadingTheSharedCache(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $search = $this->createMock(UserSearch::class);
        $search->expects(self::once())->method('getContributorByStep')->willReturn(new ElasticsearchPaginatedResult(entities: [], cursors: [], totalCount: 37));
        $adapter = $container->get(id: PromiseAdapterInterface::class);
        self::assertInstanceOf(PromiseAdapterInterface::class, $adapter);
        $tokenStorage = $container->get(id: 'security.token_storage');
        self::assertInstanceOf(TokenStorageInterface::class, $tokenStorage);
        $cache = $container->get(id: RedisTagCache::class);
        self::assertInstanceOf(RedisTagCache::class, $cache);
        $loader = new CollectStepContributorCountDataLoader(
            promiseFactory: $adapter,
            cache: $cache,
            logger: new NullLogger(),
            userSearch: $search,
            cachePrefix: 'CollectStepContributorCountTest-' . bin2hex(string: random_bytes(length: 8)),
            cacheTtl: 120,
            debug: true,
            collector: new GraphQLCollector(),
            stopwatch: new Stopwatch(),
            enableCache: true
        );
        $resolver = new CollectStepContributorCountResolver(logger: new NullLogger(), collectStepCountContributorDataLoader: $loader, tokenStorage: $tokenStorage, adapter: $adapter);
        $project = (new Project())->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_ADMIN);
        $step = (new CollectStep())->setId(id: 'restricted-count-test');
        $step->setProjectAbstractStep(projectAbstractStep: (new ProjectAbstractStep())->setProject(project: $project)->setStep(step: $step));
        $admin = (new User())->setRoles(roles: ['ROLE_ADMIN']);

        try {
            $tokenStorage->setToken(token: null);
            self::assertSame(0, $adapter->await(promise: $resolver(collectStep: $step)));
            $tokenStorage->setToken(token: new UsernamePasswordToken(user: $admin, firewallName: 'main', roles: $admin->getRoles()));
            self::assertSame(37, $adapter->await(promise: $resolver(collectStep: $step)));
            $loader->clearAll();
            $tokenStorage->setToken(token: new UsernamePasswordToken(user: new User(), firewallName: 'main', roles: ['ROLE_USER']));
            self::assertSame(0, $adapter->await(promise: $resolver(collectStep: $step)));
            $tokenStorage->setToken(token: new UsernamePasswordToken(user: $admin, firewallName: 'main', roles: $admin->getRoles()));
            self::assertSame(37, $adapter->await(promise: $resolver(collectStep: $step)));
            $project->setVisibility(visibility: ProjectVisibilityMode::VISIBILITY_PUBLIC);
            $tokenStorage->setToken(token: null);
            $publicCount = $adapter->await(promise: $resolver(collectStep: $step));
            self::assertSame(37, $publicCount);
        } finally {
            $loader->invalidateAll();
            $tokenStorage->setToken(token: null);
        }
    }
}
