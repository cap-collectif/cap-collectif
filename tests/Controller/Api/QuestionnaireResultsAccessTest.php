<?php

namespace Capco\Tests\Controller\Api;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\PublicApiToken;
use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\QuestionnaireType;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises GraphQL over HTTP; observes hydration only for the explicit performance regression.
 */
class QuestionnaireResultsAccessTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot();
        $this->entityManager = self::getContainer()->get(id: 'doctrine')->getManager();
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        $this->entityManager->clear();
        parent::tearDown();
    }

    public function testRankingCountsOnlyCompletedPublishedNonDraftRepliesBeforeAndAfterViewerReplies(): void
    {
        $choice = $this->entityManager->find(className: QuestionChoice::class, id: 'ljQuestionChoiceIsARanking');
        $question = $choice->getQuestion();
        $author = $this->entityManager->find(className: User::class, id: 'user5');
        $completed = (new Reply())->setCompletedStatus()->setPublishedAt(publishedAt: new \DateTime());
        $incomplete = (new Reply())->setMissingRequirementsStatus()->setPublishedAt(publishedAt: new \DateTime());
        $unpublished = (new Reply())->setCompletedStatus();
        $draft = (new Reply())->setCompletedStatus()->setDraft(draft: true)->setPublishedAt(publishedAt: new \DateTime());

        foreach ([$completed, $incomplete, $unpublished, $draft] as $reply) {
            $reply->setAuthor(author: $author)->setQuestionnaire(questionnaire: $question->getQuestionnaire());
            $this->entityManager->persist($reply);
            $this->entityManager->persist((new ValueResponse())
                ->setReply(reply: $reply)
                ->setQuestion(question: $question)
                ->setValue(value: ['labels' => [$choice->getTitle()]]));
        }

        // The publishable listener automatically publishes replies from confirmed authors.
        $this->entityManager->flush();
        $this->entityManager->getConnection()->update(
            table: 'reply',
            data: ['published' => 0, 'publishedAt' => null],
            criteria: ['id' => $unpublished->getId()]
        );

        $query = 'query($choice: ID!, $questionnaire: ID!) {
            before: node(id: $choice) { ...Ranking }
            questionnaire: node(id: $questionnaire) {
                ... on Questionnaire { viewerReplies(first: 1) { totalCount } }
            }
            after: node(id: $choice) { ...Ranking }
        }
        fragment Ranking on QuestionChoice {
            ranking { position responses { totalCount } }
        }';
        $variables = [
            'choice' => GlobalId::toGlobalId(type: 'QuestionChoice', id: $choice->getId()),
            'questionnaire' => GlobalId::toGlobalId(type: 'Questionnaire', id: $question->getQuestionnaire()->getId()),
        ];
        $data = $this->request(viewerId: 'userAdmin', query: $query, variables: $variables);

        $expected = [['position' => 1, 'responses' => ['totalCount' => 1]]];
        self::assertSame($expected, $data['before']['ranking']);
        self::assertSame($expected, $data['after']['ranking']);
    }

    public function testRankingIncludesAnalysisResponsesWithoutReply(): void
    {
        $choice = $this->entityManager->find(className: QuestionChoice::class, id: 'ljQuestionChoiceIsARanking');
        $question = $choice->getQuestion();
        $question->getQuestionnaire()->setType(type: QuestionnaireType::QUESTIONNAIRE_ANALYSIS);
        $analysis = $this->entityManager->find(className: ProposalAnalysis::class, id: 'proposalAnalysis1');
        $this->entityManager->persist((new ValueResponse())
            ->setAnalysis(analysis: $analysis)
            ->setQuestion(question: $question)
            ->setValue(value: ['labels' => [$choice->getTitle()]]));

        $this->assertSingleFirstPlaceRanking(choice: $choice);
    }

    public function testReadingOwnReplyCountDoesNotHydrateQuestionnairesOrProjects(): void
    {
        $query = '{ viewer { replies(first: 0) { totalCount } } }';
        $data = $this->request(viewerId: 'user5', query: $query);

        self::assertGreaterThan(0, $data['viewer']['replies']['totalCount']);
        $this->assertNoQuestionnairesOrProjectsHydrated();

        $otherOwner = $this->entityManager->find(className: User::class, id: 'userTheo');
        self::assertInstanceOf(User::class, $otherOwner);
        for ($i = 0; $i < 30; ++$i) {
            $this->entityManager->persist((new Questionnaire())
                ->setTitle(title: 'Unrelated questionnaire ' . $i)
                ->setOwner(owner: $otherOwner));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame($data, $this->request(viewerId: 'user5', query: $query));
        $this->assertNoQuestionnairesOrProjectsHydrated();
    }

    public function testUserReplyPagesAreCappedWithoutTruncatingTheCount(): void
    {
        $query = 'query($first: Int!, $after: String) {
            viewer { replies(first: $first, after: $after) {
                totalCount edges { cursor node { id } } pageInfo { endCursor hasNextPage }
            } }
        }';
        $before = $this->request(viewerId: 'user5', query: $query, variables: ['first' => 0])['viewer']['replies']['totalCount'];
        $author = $this->entityManager->find(className: User::class, id: 'user5');
        $questionnaire = $this->entityManager->find(className: Questionnaire::class, id: 'questionnaire1');
        self::assertInstanceOf(User::class, $author);
        self::assertInstanceOf(Questionnaire::class, $questionnaire);
        for ($i = 0; $i < 101; ++$i) {
            $this->entityManager->persist((new Reply())
                ->setAuthor(author: $author)->setQuestionnaire(questionnaire: $questionnaire));
        }
        $this->entityManager->flush();

        $page = $this->request(viewerId: 'user5', query: $query, variables: ['first' => 1000])['viewer']['replies'];
        self::assertCount(100, $page['edges']);
        self::assertSame($before + 101, $page['totalCount']);
        self::assertTrue($page['pageInfo']['hasNextPage']);
        $next = $this->request(viewerId: 'user5', query: $query, variables: ['first' => 1, 'after' => $page['pageInfo']['endCursor']])['viewer']['replies'];
        self::assertSame($page['totalCount'], $next['totalCount']);
        self::assertCount(1, $next['edges']);
        self::assertSame([], array_intersect(array_column(array: $page['edges'], column_key: 'cursor'), array_column(array: $next['edges'], column_key: 'cursor')));
    }

    /** @dataProvider visibleStepFilters */
    public function testMixedProjectCountsPreserveVisibleStepFilters(string $stepId, string $stepType, string $authorId, string $viewerId): void
    {
        $projectId = 'projectWithAnonymousQuestionnaire';
        $this->entityManager->getConnection()->update(table: 'project_abstractstep', data: ['project_id' => $projectId], criteria: ['step_id' => $stepId]);
        $this->entityManager->getConnection()->update(table: 'project_abstractstep', data: ['project_id' => $projectId], criteria: ['step_id' => 'debateStepCannabis']);
        $author = $this->entityManager->find(className: User::class, id: $authorId);
        self::assertInstanceOf(User::class, $author);
        $term = 'VisibleStepAuthor' . bin2hex(string: random_bytes(length: 8));
        $this->entityManager->getConnection()->update(table: 'fos_user', data: ['username' => $term], criteria: ['id' => $authorId]);
        $query = 'query($project: ID!, $step: ID!, $questionnaire: ID!, $foreign: ID!, $term: String!, $missing: String!, $wrongVip: Boolean!, $after: String) {
            node(id: $project) { ... on Project {
                global: contributors { totalCount }
                projectProbe: contributors(term: $missing) { totalCount }
                projectCountOnly: contributors(term: $term) { totalCount }
                projectWithEdges: contributors(term: $term, first: 100, after: $after) {
                    totalCount edges { node { id } } pageInfo { endCursor hasNextPage }
                }
                questionnaireProbe: contributors(step: $questionnaire, term: $missing) { totalCount }
                foreignProbe: contributors(step: $foreign, term: $missing) { totalCount }
                countOnly: contributors(step: $step, term: $term) { totalCount }
                withEdges: contributors(step: $step, term: $term, first: 100, after: $after) {
                    totalCount edges { node { id } } pageInfo { endCursor hasNextPage }
                }
                missing: contributors(step: $step, term: $missing) { totalCount }
                wrongVip: contributors(step: $step, term: $term, vip: $wrongVip) { totalCount }
            } }
        }';
        $variables = [
            'project' => GlobalId::toGlobalId(type: 'Project', id: $projectId),
            'step' => GlobalId::toGlobalId(type: $stepType, id: $stepId),
            'questionnaire' => GlobalId::toGlobalId(type: 'QuestionnaireStep', id: 'qStepProjectAnonymousQuestionnaire'),
            'foreign' => GlobalId::toGlobalId(type: 'CollectStep', id: 'collectstep2'),
            'term' => $term,
            'missing' => 'no-contributor-' . bin2hex(string: random_bytes(length: 8)),
            'wrongVip' => !$author->isVip(),
        ];
        $data = $this->request(viewerId: $viewerId, query: $query, variables: $variables)['node'];
        self::assertSame(0, $data['missing']['totalCount']);
        self::assertSame(0, $data['wrongVip']['totalCount']);
        self::assertGreaterThan(0, $data['global']['totalCount']);
        self::assertSame(0, $data['projectProbe']['totalCount']);
        if ('userTheo' === $viewerId) {
            foreach (['questionnaireProbe', 'foreignProbe'] as $field) {
                self::assertSame($data['global'], $data[$field]);
            }
        } else {
            self::assertSame(0, $data['questionnaireProbe']['totalCount']);
            self::assertSame(0, $data['foreignProbe']['totalCount']);
        }
        self::assertSame(1, $data['projectCountOnly']['totalCount']);
        self::assertSame($data['projectCountOnly']['totalCount'], $data['projectWithEdges']['totalCount']);
        self::assertSame($data['projectWithEdges']['edges'], $data['withEdges']['edges']);
        self::assertSame([['node' => ['id' => GlobalId::toGlobalId(type: 'User', id: $authorId)]]], $data['withEdges']['edges']);
        self::assertSame(1, $data['countOnly']['totalCount']);
        self::assertSame($data['countOnly']['totalCount'], $data['withEdges']['totalCount']);
        self::assertFalse($data['withEdges']['pageInfo']['hasNextPage']);
        $variables['after'] = $data['withEdges']['pageInfo']['endCursor'];
        $after = $this->request(viewerId: $viewerId, query: $query, variables: $variables)['node'];
        self::assertSame([], $after['projectWithEdges']['edges']);
        self::assertSame(1, $after['projectWithEdges']['totalCount']);
        self::assertSame([], $after['withEdges']['edges']);
        self::assertSame($data['countOnly']['totalCount'], $after['withEdges']['totalCount']);
    }

    /** @return iterable<string, array{string, string, string, string}> */
    public static function visibleStepFilters(): iterable
    {
        yield 'restricted collect step' => ['collectstep1', 'CollectStep', 'userWelcomattic', 'userTheo'];

        yield 'restricted consultation step' => ['cstep1', 'ConsultationStep', 'user5', 'userTheo'];

        yield 'manager collect step' => ['collectstep1', 'CollectStep', 'userWelcomattic', 'userAdmin'];

        yield 'manager consultation step' => ['cstep1', 'ConsultationStep', 'user5', 'userAdmin'];
    }

    public function testQuestionnaireOnlyContributorFiltersPreserveSafeVolumes(): void
    {
        $query = 'query($project: ID!, $term: String!) {
            node(id: $project) { ... on Project {
                global: contributors(first: 1) {
                    totalCount edges { node { id } } pageInfo { endCursor hasNextPage }
                }
                filtered: contributors(first: 1, term: $term) {
                    totalCount edges { node { id } } pageInfo { endCursor hasNextPage }
                }
            } }
        }';
        $data = $this->request(viewerId: 'userTheo', query: $query, variables: [
            'project' => GlobalId::toGlobalId(type: 'Project', id: 'projectWithAnonymousQuestionnaire'),
            'term' => 'no-contributor-' . bin2hex(string: random_bytes(length: 8)),
        ])['node'];

        self::assertGreaterThan(0, $data['global']['totalCount']);
        self::assertSame([], $data['global']['edges']);
        self::assertSame(['endCursor' => null, 'hasNextPage' => false], $data['global']['pageInfo']);
        self::assertSame($data['global'], $data['filtered']);
    }

    /** @dataProvider resultManagers */
    public function testProjectOwnershipTakesPrecedenceAcrossReplyReadPaths(
        bool $attached,
        ?string $owner,
        ?string $organization,
        string $viewer,
        bool $allowed
    ): void {
        $connection = $this->entityManager->getConnection();
        // This reply belongs to user1. Managers below cannot rely on author access.
        // Private participation excludes the independent public-profile metadata grant.
        $connection->update(table: 'reply', data: ['private' => true], criteria: ['id' => 'replyQuestionnaireAnonPOwner']);
        $connection->update(table: 'questionnaire', data: [
            'owner_id' => $attached ? 'user5' : $owner,
            'organizationOwner_id' => $attached ? null : $organization,
            'step_id' => $attached ? 'qStepOwnerAnonQuestionnaire' : null,
        ], criteria: ['id' => 'questionnaireProjectOwnerAnonymous']);
        if ($attached) {
            $connection->update(table: 'project', data: [
                'owner_id' => $owner,
                'organizationOwner_id' => $organization,
            ], criteria: ['id' => 'projectWithOwner']);
        }

        $replyId = GlobalId::toGlobalId(type: 'Reply', id: 'replyQuestionnaireAnonPOwner');
        $data = $this->request(viewerId: $viewer, query: '
            query($reply: ID!, $author: ID!, $project: ID!, $attached: Boolean!) {
                direct: node(id: $reply) { id }
                author: node(id: $author) {
                    ... on User { replies(first: 100) { edges { node { id } } } }
                }
                project: node(id: $project) @include(if: $attached) {
                    ... on Project { contributions(first: 100, type: REPLY) { edges { node { id } } } }
                }
            }
        ', variables: [
            'reply' => $replyId,
            'author' => GlobalId::toGlobalId(type: 'User', id: 'user1'),
            'project' => GlobalId::toGlobalId(type: 'Project', id: 'projectWithOwner'),
            'attached' => $attached,
        ]);

        self::assertSame($allowed ? ['id' => $replyId] : null, $data['direct']);
        $replyEdge = ['node' => ['id' => $replyId]];
        self::assertSame($allowed, \in_array(needle: $replyEdge, haystack: $data['author']['replies']['edges'], strict: true));
        if ($attached) {
            self::assertSame($allowed, \in_array(needle: $replyEdge, haystack: $data['project']['contributions']['edges'], strict: true));
        }
    }

    /** @return \Generator<string, array{bool, null|string, null|string, string, bool}> */
    public static function resultManagers(): \Generator
    {
        yield 'project owner differs from questionnaire owner' => [true, 'userTheo', null, 'userTheo', true];

        yield 'questionnaire owner cannot override project owner' => [true, 'userTheo', null, 'user5', false];

        yield 'project organization admin' => [true, null, 'organization2', 'valerieMassonDelmotte', true];

        yield 'project organization ordinary member' => [true, null, 'organization2', 'ChristopheCassou', true];

        yield 'project member of multiple organizations' => [true, null, 'organization2', 'userMultipleOrganizations', true];

        yield 'other project organization' => [true, null, 'organization2', 'userMickael', false];

        yield 'project user owner overrides organization' => [true, 'userTheo', 'organization2', 'ChristopheCassou', false];

        yield 'project user owner retains access' => [true, 'userTheo', 'organization2', 'userTheo', true];

        yield 'ownerless project never falls back to questionnaire owner' => [true, null, null, 'user5', false];

        yield 'standalone owner' => [false, 'userTheo', null, 'userTheo', true];

        yield 'standalone non-owner' => [false, 'userTheo', null, 'user5', false];

        yield 'standalone organization admin' => [false, null, 'organization2', 'valerieMassonDelmotte', true];

        yield 'standalone organization ordinary member' => [false, null, 'organization2', 'ChristopheCassou', true];

        yield 'other standalone organization' => [false, null, 'organization2', 'userMickael', false];

        yield 'standalone user owner overrides organization' => [false, 'userTheo', 'organization2', 'ChristopheCassou', false];

        yield 'standalone user owner retains access' => [false, 'userTheo', 'organization2', 'userTheo', true];
    }

    private function assertNoQuestionnairesOrProjectsHydrated(): void
    {
        foreach ($this->entityManager->getUnitOfWork()->getIdentityMap() as $entities) {
            foreach ($entities as $entity) {
                self::assertNotInstanceOf(Questionnaire::class, $entity);
                self::assertNotInstanceOf(AbstractStep::class, $entity);
                self::assertNotInstanceOf(Project::class, $entity);
            }
        }
    }

    private function assertSingleFirstPlaceRanking(QuestionChoice $choice): void
    {
        $query = 'query($id: ID!) {
            node(id: $id) { ... on QuestionChoice { ranking { position responses { totalCount } } } }
        }';
        $variables = ['id' => GlobalId::toGlobalId(type: 'QuestionChoice', id: $choice->getId())];
        $data = $this->request(viewerId: 'userAdmin', query: $query, variables: $variables);
        self::assertSame([['position' => 1, 'responses' => ['totalCount' => 1]]], $data['node']['ranking']);
    }

    /**
     * @param array<string, mixed> $variables
     *
     * @return array<string, mixed>
     */
    private function request(string $viewerId, string $query, array $variables = []): array
    {
        $viewer = $this->entityManager->find(className: User::class, id: $viewerId);
        self::assertInstanceOf(User::class, $viewer);
        $token = bin2hex(string: random_bytes(length: 16));
        $this->entityManager->persist(new PublicApiToken(user: $viewer, value: $token));
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->client->request(method: 'POST', uri: 'https://capco.test/graphql/internal', parameters: [], files: [], server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ], content: json_encode(value: ['query' => $query, 'variables' => $variables], flags: \JSON_THROW_ON_ERROR));

        self::assertResponseIsSuccessful();
        $body = json_decode(json: (string) $this->client->getResponse()->getContent(), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
        self::assertArrayNotHasKey('errors', $body, json_encode(value: $body, flags: \JSON_THROW_ON_ERROR));

        return $body['data'];
    }
}
