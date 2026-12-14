<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Resolver;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\Manager\RepositoryManager;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\FilterCollection;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\RequestStack;

/** @internal */
final class GlobalIdResolverBatchVisibilityTest extends TestCase
{
    /** @dataProvider batchCases */
    public function testRejectsTheWholeBatchIfAnyProposalIsNotVisible(bool $globalIds, bool $hiddenFirst): void
    {
        $viewer = new User();
        $visible = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer);
        $hidden = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: new User())->setRequiresPriorModeration(requiresPriorModeration: true);
        $proposals = $hiddenFirst ? [$hidden, $visible] : [$visible, $hidden];
        $ids = $globalIds ? [GlobalId::toGlobalId(type: 'Proposal', id: 'first'), GlobalId::toGlobalId(type: 'Proposal', id: 'second')] : ['first', 'second'];

        self::assertNull($this->resolver(proposals: $proposals)->resolveTypeByIds(uuidOrGlobalIds: $ids, userOrAnon: $viewer, type: 'Proposal'));
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function batchCases(): iterable
    {
        yield 'global IDs, hidden first' => [true, true];

        yield 'global IDs, hidden last' => [true, false];

        yield 'raw IDs, hidden first' => [false, true];

        yield 'raw IDs, hidden last' => [false, false];
    }

    /** @dataProvider idFormats */
    public function testRejectsPartiallyResolvedBatchesButAcceptsDuplicateIds(bool $globalIds): void
    {
        $viewer = new User();
        $proposal = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer);
        $first = $globalIds ? GlobalId::toGlobalId(type: 'Proposal', id: 'first') : 'first';
        $missing = $globalIds ? GlobalId::toGlobalId(type: 'Proposal', id: 'missing') : 'missing';
        $resolver = $this->resolver(proposals: [$proposal]);

        self::assertNull($resolver->resolveTypeByIds(uuidOrGlobalIds: [$first, $missing], userOrAnon: $viewer, type: 'Proposal'));
        self::assertSame([$proposal], $resolver->resolveTypeByIds(uuidOrGlobalIds: [$first, $first], userOrAnon: $viewer, type: 'Proposal'));
    }

    /** @dataProvider idFormats */
    public function testReturnsTheBatchWhenEveryProposalIsVisible(bool $globalIds): void
    {
        $viewer = new User();
        $proposals = [(new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer), (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer)];
        $ids = $globalIds ? [GlobalId::toGlobalId(type: 'Proposal', id: 'first'), GlobalId::toGlobalId(type: 'Proposal', id: 'second')] : ['first', 'second'];

        self::assertSame($proposals, $this->resolver(proposals: $proposals)->resolveTypeByIds(uuidOrGlobalIds: $ids, userOrAnon: $viewer, type: 'Proposal'));
    }

    /** @return iterable<string, array{bool}> */
    public static function idFormats(): iterable
    {
        yield 'global IDs' => [true];

        yield 'raw IDs' => [false];
    }

    public function testRejectsGlobalIdsOfTheWrongTypeAndMixedFormats(): void
    {
        $viewer = new User();
        $proposal = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer);
        $resolver = $this->resolver(proposals: [$proposal]);
        $proposalId = GlobalId::toGlobalId(type: 'Proposal', id: 'first');

        self::assertNull($resolver->resolveTypeByIds(uuidOrGlobalIds: [$proposalId, GlobalId::toGlobalId(type: 'User', id: 'first')], userOrAnon: $viewer, type: 'Proposal'));
        self::assertNull($resolver->resolveTypeByIds(uuidOrGlobalIds: [$proposalId, 'first'], userOrAnon: $viewer, type: 'Proposal'));
    }

    public function testRawIdUsesTheRequestedRepositoryAndNeverFallsBackToAnotherType(): void
    {
        $proposal = (new Proposal())->setProposalForm(proposalForm: new ProposalForm());
        $user = new User();
        $context = new \ArrayObject(array: ['disable_acl' => true]);

        self::assertSame([$user], $this->resolver(proposals: [$proposal], users: [$user])->resolveTypeByIds(uuidOrGlobalIds: ['same-id'], userOrAnon: null, type: 'User', context: $context));
        self::assertNull($this->resolver(proposals: [$proposal])->resolveTypeByIds(uuidOrGlobalIds: ['same-id'], userOrAnon: null, type: 'User', context: $context));
        self::assertNull($this->resolver(proposals: [$proposal], users: [$user])->resolveTypeByIds(uuidOrGlobalIds: ['same-id'], userOrAnon: null, type: 'Unknown', context: $context));
    }

    /** @dataProvider filterStates */
    public function testRestoresFilterStatesForEveryExit(bool $globalIds, bool $completionEnabled, bool $softDeletedEnabled): void
    {
        foreach (['success', 'partial', 'exception'] as $outcome) {
            $states = [ContributionCompletionStatusFilter::FILTER_NAME => $completionEnabled, 'softdeleted' => $softDeletedEnabled];
            $initialStates = $states;
            $filters = $this->createStub(FilterCollection::class);
            $filters->method('isEnabled')->willReturnCallback(static function ($name) use (&$states) { return $states[$name]; });
            $filters->method('disable')->willReturnCallback(static function ($name) use (&$states) { $states[$name] = false; });
            $filters->method('enable')->willReturnCallback(static function ($name) use (&$states) { $states[$name] = true; });
            $viewer = (new User())->addRole(role: 'ROLE_ADMIN');
            $proposal = (new Proposal())->setProposalForm(proposalForm: new ProposalForm())->setAuthor(author: $viewer);
            $first = $globalIds ? GlobalId::toGlobalId(type: 'Proposal', id: 'first') : 'first';
            $missing = $globalIds ? GlobalId::toGlobalId(type: 'Proposal', id: 'missing') : 'missing';
            $ids = 'partial' === $outcome ? [$first, $missing] : [$first];
            $resolver = $this->resolver(proposals: [$proposal], filters: $filters, throws: 'exception' === $outcome);

            try {
                $result = $resolver->resolveTypeByIds(uuidOrGlobalIds: $ids, userOrAnon: $viewer, type: 'Proposal');
                self::assertNotSame('exception', $outcome);
                self::assertSame('success' === $outcome ? [$proposal] : null, $result);
            } catch (\RuntimeException $exception) {
                self::assertSame('exception', $outcome);
                self::assertSame('repository failure', $exception->getMessage());
            }
            self::assertSame($initialStates, $states);
        }
    }

    /** @return iterable<int, array{bool, bool, bool}> */
    public static function filterStates(): iterable
    {
        foreach ([true, false] as $globalIds) {
            foreach ([true, false] as $completionEnabled) {
                foreach ([true, false] as $softDeletedEnabled) {
                    yield [(bool) $globalIds, (bool) $completionEnabled, (bool) $softDeletedEnabled];
                }
            }
        }
    }

    /**
     * @param list<Proposal> $proposals
     * @param list<User>     $users
     */
    private function resolver(array $proposals, ?FilterCollection $filters = null, bool $throws = false, array $users = []): GlobalIdResolver
    {
        $repository = $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->addMethods(['findById'])->getMock();
        if ($throws) {
            $repository->method('findById')->willThrowException(new \RuntimeException(message: 'repository failure'));
        } else {
            $repository->method('findById')->willReturn($proposals);
        }
        $container = new Container();
        $container->set(id: ProposalRepository::class, service: $repository);
        $userRepository = $this->getMockBuilder(UserRepository::class)->disableOriginalConstructor()->addMethods(['findById'])->getMock();
        $userRepository->method('findById')->willReturn($users);
        $container->set(id: UserRepository::class, service: $userRepository);
        if (null === $filters) {
            $filters = $this->createStub(FilterCollection::class);
            $filters->method('isEnabled')->willReturn(false);
        }
        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('getFilters')->willReturn($filters);

        return new GlobalIdResolver(
            container: $container,
            logger: new NullLogger(),
            entityManager: $manager,
            repositoryManager: new RepositoryManager(),
            requestStack: new RequestStack(),
            participantHelper: $this->createStub(ParticipantHelper::class),
            resultsAccess: $this->createStub(QuestionnaireResultsAccessResolver::class)
        );
    }
}
