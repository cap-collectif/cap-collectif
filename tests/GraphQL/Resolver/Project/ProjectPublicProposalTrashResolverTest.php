<?php

namespace Capco\Tests\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\ProposalFormObjectType;
use Capco\AppBundle\GraphQL\Resolver\Project\ProjectPublicProposalTrashResolver;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/** @internal */
final class ProjectPublicProposalTrashResolverTest extends TestCase
{
    public function testHiddenCardNeverContainsTheProposalContentOrIdentifier(): void
    {
        $proposal = $this->proposal(status: Trashable::STATUS_INVISIBLE);
        $entry = $this->resolver()->project(proposal: $proposal);

        self::assertSame([
            'hidden' => true,
            'isOpinion' => false,
            'visibleProposal' => null,
            'authorName' => 'Test author',
            'date' => $proposal->getCreatedAt(),
            'reason' => 'Public moderation reason',
        ], $entry);
        self::assertArrayNotHasKey('id', $entry);
        self::assertArrayNotHasKey('proposal', $entry);
        self::assertStringNotContainsString('Private content', json_encode(value: $entry, flags: \JSON_THROW_ON_ERROR));
    }

    public function testVisibleCardContainsThePublicTitleAndLink(): void
    {
        $proposal = $this->proposal(status: Trashable::STATUS_VISIBLE);
        $entry = $this->resolver()->project(proposal: $proposal, viewer: $proposal->getAuthor());
        self::assertFalse($entry['hidden']);
        self::assertSame($proposal, $entry['visibleProposal']);
        self::assertSame('Public moderation reason', $entry['reason']);
    }

    public function testHiddenOpinionUsesItsOwnFormType(): void
    {
        $proposal = $this->proposal(status: Trashable::STATUS_INVISIBLE);
        $proposal->getProposalForm()->setObjectType(objectType: ProposalFormObjectType::OPINION);
        self::assertTrue($this->resolver()->project(proposal: $proposal)['isOpinion']);
    }

    public function testHiddenCardAllowsMissingAuthorAndReason(): void
    {
        $proposal = $this->proposal(status: Trashable::STATUS_INVISIBLE)->setAuthor(author: null)->setTrashedReason(trashedReason: null);
        $entry = $this->resolver()->project(proposal: $proposal);
        self::assertNull($entry['authorName']);
        self::assertNull($entry['reason']);
        self::assertNull($entry['visibleProposal']);
    }

    public function testHiddenCardUsesAnonymizedContributorName(): void
    {
        $author = (new User())->setUsername(username: 'Original name')->setAnonymizedAt(anonymizedAt: new \DateTime(datetime: '2026-01-01'));
        $proposal = $this->proposal(status: Trashable::STATUS_INVISIBLE)->setAuthor(author: $author);
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturn('Utilisateur anonymisé');
        $entry = $this->resolver(repository: null, translator: $translator)->project(proposal: $proposal);
        self::assertSame('Utilisateur anonymisé', $entry['authorName']);
        self::assertNull($entry['visibleProposal']);
    }

    public function testVisibleProposalWithoutAccessHasNoProposalObject(): void
    {
        $proposal = $this->createMock(Proposal::class);
        $proposal->method('getTrashedStatus')->willReturn(Trashable::STATUS_VISIBLE);
        $proposal->method('viewerCanSee')->willReturn(false);
        $proposal->method('getProposalForm')->willReturn(new ProposalForm());
        $proposal->method('getCreatedAt')->willReturn(new \DateTimeImmutable(datetime: '2026-01-02T10:00:00+00:00'));
        $entry = $this->resolver()->project(proposal: $proposal);
        self::assertTrue($entry['hidden']);
        self::assertNull($entry['visibleProposal']);
    }

    public function testPrivateProjectDoesNotQueryOrExposeItsTrash(): void
    {
        $repository = $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->onlyMethods(['getPublicTrashQueryBuilder'])->getMock();
        $repository->expects(self::never())->method('getPublicTrashQueryBuilder');
        $resolver = $this->resolver(repository: $repository);
        $project = (new Project())->setVisibility(visibility: 0);
        $connection = $resolver(project: $project, args: new Argument(rawArguments: ['first' => 20]));
        self::assertSame(0, $connection->getTotalCount());
        self::assertCount(0, $connection->getEdges());
    }

    public function testPrivateSelectionsArePrefetchedOnceForTheCurrentPage(): void
    {
        $privateStep = (new CollectStep())->setPrivate(private: true);
        $privateForm = (new ProposalForm())->setStep(step: $privateStep);
        $first = $this->proposal(status: Trashable::STATUS_VISIBLE)->setProposalForm(proposalForm: $privateForm);
        $second = $this->proposal(status: Trashable::STATUS_VISIBLE)->setProposalForm(proposalForm: $privateForm);
        $hidden = $this->proposal(status: Trashable::STATUS_INVISIBLE)->setProposalForm(proposalForm: $privateForm);
        $public = $this->proposal(status: Trashable::STATUS_VISIBLE);
        $repository = $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->onlyMethods(['prefetchTrashSelections'])->getMock();
        $repository->expects(self::once())->method('prefetchTrashSelections')->with([$first, $second]);
        $this->resolver(repository: $repository)->prefetchPrivateSelections(proposals: [$first, $hidden, $public, $second], includePrivate: false);
    }

    public function testProjectEditorsDoNotNeedSelectionPrefetch(): void
    {
        $repository = $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->onlyMethods(['prefetchTrashSelections'])->getMock();
        $repository->expects(self::never())->method('prefetchTrashSelections');
        $this->resolver(repository: $repository)->prefetchPrivateSelections(proposals: [$this->proposal(status: Trashable::STATUS_VISIBLE)], includePrivate: true);
    }

    /** @dataProvider privateAccessCases */
    public function testProjectEditRightControlsPrivateCollectionFilter(bool $granted): void
    {
        $project = (new Project())->setVisibility(visibility: 2);
        $repository = $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->onlyMethods(['getPublicTrashQueryBuilder'])->getMock();
        $repository->expects(self::once())->method('getPublicTrashQueryBuilder')->with($project, $granted)->willThrowException(new \RuntimeException(message: 'Query reached'));
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn($granted);
        $this->expectExceptionMessage('Query reached');
        ($this->resolver(repository: $repository, translator: null, checker: $checker))(project: $project, args: new Argument(rawArguments: ['first' => 1]), viewer: new User());
    }

    /** @return iterable<string, array{bool}> */
    public static function privateAccessCases(): iterable
    {
        yield 'project editor' => [true];

        yield 'other viewer' => [false];
    }

    /** @dataProvider paginationCases */
    public function testPaginationUsesTheEffectivePageSize(?int $requested, int $expected): void
    {
        $args = new Argument(rawArguments: null === $requested ? [] : ['first' => $requested]);
        $rows = array_fill(start_index: 0, count: $expected, value: ['hidden' => true]);
        $connection = $this->resolver()->connectionFromRows(rows: $rows, args: $args, offset: 0, total: 150);

        self::assertCount($expected, $connection->getEdges());
        self::assertTrue($connection->getPageInfo()->getHasNextPage());
        self::assertSame(150, $connection->getTotalCount());
        $cursor = $connection->getPageInfo()->getEndCursor();
        self::assertStringNotContainsString('Private content', base64_decode(string: (string) $cursor));
    }

    /** @return iterable<string, array{?int, int}> */
    public static function paginationCases(): iterable
    {
        yield 'default page size' => [null, 20];

        yield 'capped page size' => [200, 100];
    }

    private function proposal(string $status): Proposal
    {
        return (new Proposal())
            ->setProposalForm(proposalForm: new ProposalForm())
            ->setTitle(title: 'Private content')
            ->setBody(body: 'Sensitive body')
            ->setAuthor(author: (new User())->setUsername(username: 'Test author'))
            ->setCreatedAt(createdAt: new \DateTimeImmutable(datetime: '2026-01-02T10:00:00+00:00'))
            ->setTrashedStatus(status: $status)
            ->setTrashedReason('Public moderation reason')
        ;
    }

    private function resolver(?ProposalRepository $repository = null, ?TranslatorInterface $translator = null, ?AuthorizationCheckerInterface $checker = null): ProjectPublicProposalTrashResolver
    {
        $repository ??= $this->getMockBuilder(ProposalRepository::class)->disableOriginalConstructor()->getMock();

        return new ProjectPublicProposalTrashResolver(
            proposals: $repository,
            contributorNameResolver: new ContributorNameResolver(translator: $translator ?? $this->createStub(TranslatorInterface::class)),
            authorizationChecker: $checker ?? $this->createStub(AuthorizationCheckerInterface::class)
        );
    }
}
