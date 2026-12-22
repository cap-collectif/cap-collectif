<?php

declare(strict_types=1);

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\ProposalSelectionVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\DataLoader\User\ViewerProposalVotesDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProposalCollectVoteRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\AppBundle\Resolver\ProposalStepVotesResolver;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\FilterCollection;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Overblog\DataLoader\Promise\Adapter\Webonyx\GraphQL\SyncPromiseAdapter;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\PromiseAdapter\Adapter\WebonyxGraphQLSyncPromiseAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Stopwatch\Stopwatch;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the public DataLoader with real GraphQL pagination and verifies that votes stay out of Redis.
 */
final class ViewerProposalVotesDataLoaderTest extends TestCase
{
    /** @dataProvider voteSteps */
    public function testVotesAreReusedWithinTheRequestWithoutRedis(bool $selection): void
    {
        $step = $selection ? new SelectionStep() : new CollectStep();
        $step->setBudget(budget: 10);
        $voteClass = $selection ? ProposalSelectionVote::class : ProposalCollectVote::class;
        $first = (new $voteClass())->setId(id: 17);
        $second = (new $voteClass())->setId(id: 42);
        [$loader, $adapter] = $this->loader(step: $step, results: [$first, $second]);

        $response = $adapter->await(promise: $loader->load(key: $this->key()));

        self::assertSame($first, $response->getEdges()[0]->getNode());
        self::assertSame($second, $response->getEdges()[1]->getNode());
        self::assertSame(2, $response->getTotalCount());
        self::assertSame(3, $response->creditsSpent);
        self::assertSame(7.0, $response->creditsLeft);
        self::assertNotNull($response->getEdges()[1]->getCursor());
        self::assertSame($response->getEdges()[1]->getCursor(), $response->getPageInfo()->getEndCursor());
        self::assertSame($response, $adapter->await(promise: $loader->load(key: $this->key())));
    }

    /** @return iterable<string, array{bool}> */
    public static function voteSteps(): iterable
    {
        yield 'collect' => [false];

        yield 'selection' => [true];
    }

    public function testEmptyPageRetainsItsBudgetWithoutRedis(): void
    {
        $step = new CollectStep();
        $step->setBudget(budget: 10);
        [$loader, $adapter] = $this->loader(step: $step, results: []);

        $response = $adapter->await(promise: $loader->load(key: $this->key()));

        self::assertSame([], $response->getEdges());
        self::assertSame(0, $response->getTotalCount());
        self::assertSame(7.0, $response->creditsLeft);
    }

    /** @return array{user: User, args: Argument} */
    private function key(): array
    {
        $user = new User();
        $user->setId(id: 'voter');

        return ['user' => $user, 'args' => new Argument(rawArguments: [
            'stepId' => 'step',
            'first' => 2,
            'orderBy' => ['field' => 'CREATED_AT', 'direction' => 'DESC'],
        ])];
    }

    /**
     * @param list<AbstractVote> $results
     *
     * @return array{ViewerProposalVotesDataLoader, WebonyxGraphQLSyncPromiseAdapter}
     */
    private function loader(CollectStep|SelectionStep $step, array $results): array
    {
        $page = $this->createStub(Paginator::class);
        $page->method('getIterator')->willReturn(new \ArrayIterator(array: $results));
        $collectVotes = $this->createStub(ProposalCollectVoteRepository::class);
        $selectionVotes = $this->createStub(ProposalSelectionVoteRepository::class);
        $repository = $step instanceof SelectionStep ? $selectionVotes : $collectVotes;
        $repository->method('getByAuthorAndStep')->willReturn($page);
        $repository->method('countByAuthorAndStep')->willReturn(\count(value: $results));
        $steps = $this->createStub(GlobalIdResolver::class);
        $steps->method('resolve')->willReturn($step);
        $credits = $this->createStub(ProposalStepVotesResolver::class);
        $credits->method('getSpentCreditsForContributor')->willReturn(3);
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('getFilters')->willReturn($this->createStub(FilterCollection::class));

        $cache = $this->createMock(RedisTagCache::class);
        $cache->expects(self::never())->method('getItem');
        $cache->expects(self::never())->method('save');
        $adapter = new WebonyxGraphQLSyncPromiseAdapter(webonyxPromiseAdapter: new SyncPromiseAdapter());
        $loader = new ViewerProposalVotesDataLoader(
            promiseFactory: $adapter,
            cache: $cache,
            logger: new NullLogger(),
            proposalCollectVoteRepository: $collectVotes,
            proposalSelectionVoteRepository: $selectionVotes,
            helper: $credits,
            globalIdResolver: $steps,
            cachePrefix: 'votes',
            cacheTtl: 60,
            debug: true,
            collector: $this->createStub(GraphQLCollector::class),
            stopwatch: new Stopwatch(),
            em: $manager,
            participantHelper: $this->createStub(ParticipantHelper::class),
        );

        return [$loader, $adapter];
    }
}
