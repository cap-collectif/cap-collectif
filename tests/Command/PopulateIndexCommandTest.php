<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalStatistics;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Capco\AppBundle\Search\ContributionSearch;
use Capco\AppBundle\Search\ProposalSearch;
use Capco\AppBundle\Search\VoteSearch;
use Capco\AppBundle\Toggle\Manager;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Elastica\Client;
use Elastica\Document;
use Elastica\Index;
use Elastica\Query;
use Elastica\Query\Ids;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Yaml\Yaml;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Rebuilds a disposable, fully mapped Elasticsearch index through the real CLI and verifies
 * documents, independently specified counters and business searches; SQL scenario changes are rolled back.
 */
final class PopulateIndexCommandTest extends KernelTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    private ?Index $index = null;
    private EntityManagerInterface $entityManager;
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $this->entityManager = $container->get(id: 'doctrine')->getManager();
        $this->entityManager->getConnection()->beginTransaction();

        // Scenario setup must not publish indexing messages or populate the shared fixture index.
        $listener = $container->get(id: ElasticsearchDoctrineListener::class);
        $this->entityManager->getEventManager()->removeEventListener(events: $listener->getSubscribedEvents(), listener: $listener);

        $this->index = $container->get(id: Client::class)->getIndex('test_population_' . bin2hex(string: random_bytes(length: 8)));
        $mapping = Yaml::parseFile(filename: __DIR__ . '/../../src/Capco/AppBundle/Elasticsearch/mapping.yaml');
        $mapping['settings']['refresh_interval'] = '-1';
        $this->index->create(args: $mapping);
        // Bind before constructing either the indexer or any search-dependent normalizer.
        $container->set(id: Index::class, service: $this->index);
        $this->commandTester = new CommandTester(command: (new Application(kernel: self::$kernel))->find(name: 'capco:es:populate'));
    }

    protected function tearDown(): void
    {
        try {
            if ($this->index && $this->index->exists()) {
                $this->index->delete();
            }
        } finally {
            if (isset($this->entityManager)) {
                $connection = $this->entityManager->getConnection();
                if ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }
                $this->entityManager->clear();
            }
            parent::tearDown();
        }
    }

    public static function featureFlagOverrides(): array
    {
        return [Manager::indexation => true];
    }

    public function testCommandFailsWithoutChangingTheIndexWhenIndexationIsDisabled(): void
    {
        $this->setFeatureFlags(overrides: [Manager::indexation => false]);

        $this->commandTester->execute(input: []);

        self::assertSame(Command::FAILURE, $this->commandTester->getStatusCode());
        self::assertStringContainsString('Please enable "indexation" feature to run this command', $this->commandTester->getDisplay());
        self::assertSame(0, $this->index->count());
    }

    public function testProjectIndexationTouchesOnlyTheSelectedProjectAndItsContributors(): void
    {
        $voter = $this->entityManager->getRepository(AbstractVote::class)->find(id: 1000)->getUser()->getId();
        // Seed an existing document for the same voter in another project.
        $this->index->addDocument(doc: new Document(id: 'vote:1051', data: [
            'objectType' => 'vote',
            'author' => ['id' => $voter],
            'project' => ['id' => 'project7'],
            'published' => false,
        ]));
        $this->index->refresh();

        $this->populateProject(projectId: 'project6');

        $this->assertDocumentFields(documentId: 'project:project6', fields: ['title' => 'Budget Participatif Rennes']);
        $this->assertDocumentFields(documentId: 'proposal:proposal1', fields: ['step.id' => 'collectstep1']);
        $this->assertDocumentFields(documentId: 'vote:1000', fields: ['proposal.id' => 'proposal2']);
        $this->assertDocumentFields(documentId: 'user:' . $voter, fields: ['id' => $voter]);
        $this->assertDocumentFields(documentId: 'participant:participant1', fields: ['id' => 'participant1']);
        $this->assertDocumentFields(documentId: 'comment:proposalComment1', fields: ['objectType' => 'comment']);
        $this->assertDocumentFields(documentId: 'vote:1051', fields: ['published' => false]);
        $this->assertDocumentsAbsent(documentIds: ['project:project7', 'proposal:proposal7', 'reply:reply1', 'vote:2000']);

        $this->populateProject(projectId: 'project9');

        $this->assertDocumentFields(documentId: 'vote:2000', fields: ['proposal.id' => 'proposal14']);
        $this->assertDocumentFields(documentId: 'vote:1000', fields: ['proposal.id' => 'proposal2']);
    }

    public function testProjectIndexationAlsoHandlesQuestionnairesConsultationsAndDebates(): void
    {
        $this->populateProject(projectId: 'project8');
        $this->assertDocumentFields(documentId: 'reply:reply1', fields: ['author.id' => 'userWelcomattic']);
        $this->assertDocumentsAbsent(documentIds: ['proposal:proposal1', 'opinion:opinion2', 'debateArgument:debateArgument1']);

        $this->populateProject(projectId: 'project1');
        $this->assertDocumentFields(documentId: 'argument:argument1', fields: ['opinion.id' => 'opinion2']);
        $this->assertDocumentFields(documentId: 'opinion:opinion2', fields: ['title' => 'Opinion 2']);
        $this->assertDocumentsAbsent(documentIds: ['debateArgument:debateArgument1', 'vote:70001']);

        $this->populateProject(projectId: 'project5');
        $this->assertDocumentFields(documentId: 'vote:70001', fields: ['opinionVersion.id' => 'version2']);

        $this->populateProject(projectId: 'projectCannabis');
        $this->assertDocumentFields(documentId: 'debateArgument:debateArgument1', fields: ['voteType' => 'FOR']);
        $this->assertDocumentFields(documentId: 'debateAnonymousVote:debateAnonymousVoteFor1', fields: ['voteType' => 'FOR']);
        $this->assertDocumentsAbsent(documentIds: ['proposal:proposal1']);
    }

    public function testProjectIndexationRejectsAnUnknownProject(): void
    {
        $tester = new CommandTester(command: (new Application(kernel: self::$kernel))->find(name: 'capco:es:populate-project'));
        $tester->execute(input: ['project-id' => 'missing-project']);

        self::assertSame(Command::INVALID, $tester->getStatusCode(), $tester->getDisplay());
        self::assertStringContainsString('Project "missing-project" does not exist.', $tester->getDisplay());
        self::assertSame(0, $this->index->count());
    }

    /**
     * @dataProvider projectFormDocuments
     *
     * @param array<string, mixed> $fields
     */
    public function testProjectIndexationIncludesConfiguredFormDocuments(string $projectId, string $documentId, array $fields): void
    {
        $this->populateProject(projectId: $projectId);

        $this->assertDocumentFields(documentId: $documentId, fields: $fields);
    }

    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function projectFormDocuments(): iterable
    {
        yield 'evaluation choice' => ['project6', 'questionChoice:questionchoice21', ['label' => 'Du pur bullshit']];

        yield 'analysis choice' => ['projectIdf', 'questionChoice:idfEvalQuestion1C1', ['label' => 'Oui']];

        yield 'district without proposals' => ['project6', 'district:district5', ['id' => 'district5']];
    }

    /** @dataProvider reassignmentIndexStates */
    public function testProjectIndexationRefreshesBothAuthorsAfterReassignment(bool $proposalAlreadyIndexed): void
    {
        $former = $this->createAuthor(username: 'Former proposal author');
        $current = $this->createAuthor(username: 'Current proposal author');
        $proposal = $this->entityManager->find(className: Proposal::class, id: 'proposal1');
        $proposal->setAuthor(author: $former);
        $this->entityManager->flush();
        $formerId = $former->getId();
        $currentId = $current->getId();

        $this->populateProject(projectId: 'project6');
        $this->assertDocumentFields(documentId: 'user:' . $formerId, fields: ['totalContributionsCount' => 1]);

        $proposal = $this->entityManager->find(className: Proposal::class, id: 'proposal1');
        $proposal->setAuthor(author: $this->entityManager->find(className: User::class, id: $currentId));
        $this->entityManager->flush();
        if ($proposalAlreadyIndexed) {
            $document = $this->index->getDocument(id: 'proposal:proposal1');
            $document->set(key: 'author', value: ['id' => $currentId]);
            $this->index->addDocument(doc: $document);
            $this->index->refresh();
        }

        $this->populateProject(projectId: 'project6');

        $this->assertDocumentFields(documentId: 'user:' . $formerId, fields: ['totalContributionsCount' => 0]);
        $this->assertDocumentFields(documentId: 'user:' . $currentId, fields: ['totalContributionsCount' => 1]);
    }

    /** @return iterable<string, array{bool}> */
    public static function reassignmentIndexStates(): iterable
    {
        yield 'proposal index still contains former author' => [false];

        yield 'proposal index already contains current author' => [true];
    }

    /** @dataProvider projectIdSpellings */
    public function testProjectIndexationRefreshesAnEventAfterItsLastProjectIsRemoved(string $projectId): void
    {
        $this->populateProject(projectId: 'project1');
        $this->assertDocumentFields(documentId: 'event:event1', fields: ['projects.0.id' => 'project1']);

        $event = $this->entityManager->find(className: Event::class, id: 'event1');
        $event->removeProject(project: $this->entityManager->find(className: Project::class, id: 'project1'));
        $this->entityManager->flush();

        $this->populateProject(projectId: $projectId);

        $this->assertDocumentFields(documentId: 'event:event1', fields: ['projects' => []]);
    }

    /** @return iterable<string, array{string}> */
    public static function projectIdSpellings(): iterable
    {
        yield 'stored ID' => ['project1'];

        yield 'uppercase ID accepted by MySQL' => ['PROJECT1'];
    }

    public function testProjectIndexationReconcilesResponsesAfterTheirQuestionnaireIsDetached(): void
    {
        $draftReply = $this->entityManager->find(className: Reply::class, id: 'reply1');
        $publishedReply = $this->entityManager->find(className: Reply::class, id: 'reply2');
        $responses = $this->entityManager->getRepository(ValueResponse::class);
        $draftResponseId = $responses->findOneBy(criteria: ['reply' => $draftReply])->getId();
        $publishedResponseId = $responses->findOneBy(criteria: ['reply' => $publishedReply])->getId();

        $this->populateProject(projectId: 'project8');
        $this->assertDocumentFields(documentId: 'response:' . $draftResponseId, fields: ['reply.id' => 'reply1', 'reply.draft' => false]);
        $this->assertDocumentFields(documentId: 'response:' . $publishedResponseId, fields: ['reply.id' => 'reply2', 'reply.draft' => false]);

        $draftReply = $this->entityManager->find(className: Reply::class, id: 'reply1');
        $draftReply->getQuestionnaire()->setStep(step: null);
        $draftReply->setDraft(draft: true);
        $this->entityManager->find(className: ValueResponse::class, id: $publishedResponseId)->setValue(value: 'Updated published response');
        $this->entityManager->flush();

        $this->populateProject(projectId: 'project8');

        $this->assertDocumentFields(documentId: 'reply:reply1', fields: ['draft' => true]);
        $this->assertDocumentsAbsent(documentIds: ['response:' . $draftResponseId]);
        $this->assertDocumentFields(documentId: 'response:' . $publishedResponseId, fields: ['textValue' => 'Updated published response']);
    }

    /** @dataProvider movedOpinionVotes */
    public function testProjectIndexationUpdatesMovedOpinionCounters(bool $voteStaysInProject, int $negativeVotes): void
    {
        // Seed only the two documents so a full bulk cannot refresh the vote by chance.
        foreach (['vote' => '1', 'opinion' => 'opinion3'] as $type => $id) {
            $this->commandTester->execute(input: ['type' => $type, '--id' => $id]);
            self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode(), $this->commandTester->getDisplay());
        }
        $this->assertDocumentFields(documentId: 'opinion:opinion3', fields: ['project.id' => 'project1', 'votesCountOk' => 1, 'votesCountNok' => 0]);

        $movedOpinion = $this->entityManager->find(className: Opinion::class, id: 'opinion3');
        $destinationOpinion = $this->entityManager->find(className: Opinion::class, id: 'opinion51');
        $movedOpinion->setConsultation(consultation: $destinationOpinion->getConsultation());
        $movedOpinion->setOpinionType(OpinionType: $destinationOpinion->getOpinionType());
        $vote = $this->entityManager->find(className: OpinionVote::class, id: 1);
        $vote->setValue(value: OpinionVote::VOTE_NOK);
        if ($voteStaysInProject) {
            $vote->setOpinion(opinion: $this->entityManager->find(className: Opinion::class, id: 'opinion2'));
        }
        $this->entityManager->flush();

        $this->populateProject(projectId: 'project1');

        $this->assertDocumentFields(documentId: 'vote:1', fields: ['value' => OpinionVote::VOTE_NOK]);
        $this->assertDocumentFields(documentId: 'opinion:opinion3', fields: ['votesCountOk' => 0, 'votesCountNok' => $negativeVotes]);
    }

    /** @return iterable<string, array{bool, int}> */
    public static function movedOpinionVotes(): iterable
    {
        yield 'vote moves with its opinion' => [false, 1];

        yield 'vote is assigned to an opinion in the original project' => [true, 0];
    }

    public function testProjectIndexationRemovesProposalsWhoseFormHasLostItsStep(): void
    {
        $this->populateProject(projectId: 'project6');
        $this->assertDocumentFields(documentId: 'proposal:proposal1', fields: ['step.id' => 'collectstep1']);

        $this->entityManager->find(className: Proposal::class, id: 'proposal1')->getProposalForm()->setStep(step: null);
        $this->entityManager->flush();

        $this->populateProject(projectId: 'project6');

        $this->assertDocumentsAbsent(documentIds: ['proposal:proposal1']);
    }

    public function testRebuildsEveryIndexableTypeWithItsBusinessFields(): void
    {
        $scenario = $this->prepareScenario();
        // Fixture associations identify generated IDs without deriving expected fields from the serializer.
        $follower = $this->entityManager->getRepository(Follower::class)->findOneBy(criteria: ['proposal' => 'proposal1', 'user' => 'user1']);
        $statistics = $this->entityManager->getRepository(ProposalStatistics::class)->findOneBy(criteria: ['proposal' => 'proposal109']);
        $valueResponse = $this->entityManager->getRepository(ValueResponse::class)->findOneBy(criteria: ['proposal' => 'proposal1', 'question' => 1]);
        $mediaResponse = $this->entityManager->getRepository(MediaResponse::class)->findOneBy(criteria: ['proposal' => 'proposal1']);
        self::assertNotNull($follower);
        self::assertNotNull($statistics);
        self::assertNotNull($valueResponse);
        self::assertNotNull($mediaResponse);
        $expected = [
            'event:event1' => ['enabled' => true, 'author.id' => 'user5'],
            'project:project1' => ['title' => 'Croissance, innovation, disruption', 'visibility' => 2],
            'consultation:default' => ['id' => 'default'],
            'opinion:' . $scenario['opinion'] => ['title' => 'Rebuild contract opinion', 'published' => true, 'author.id' => $scenario['author']],
            'opinionVersion:version1' => ['title' => 'Modification 1', 'author.id' => 'user5'],
            'proposal:' . $scenario['first'] => ['proposalTitle' => 'Rebuildcontract orchard', 'author.id' => $scenario['author'], 'step.id' => 'collectstep1', 'status.id' => 'status1'],
            'proposal:' . $scenario['incomplete'] => ['completionStatus' => ContributionCompletionStatus::MISSING_REQUIREMENTS],
            'proposal:' . $scenario['draft'] => ['draft' => true],
            'theme:theme1' => ['title' => 'Immobilier'],
            'argument:argument1' => ['body' => 'Coucou, je suis un bel argument !', 'opinion.id' => 'opinion2'],
            'vote:' . $scenario['vote'] => ['value' => 1, 'opinion.id' => $scenario['opinion']],
            'vote:70001' => ['published' => true, 'opinionVersion.id' => 'version2'],
            'reply:reply1' => ['draft' => false, 'author.id' => 'userWelcomattic'],
            'district:district1' => ['id' => 'district1'],
            'source:source1' => ['title' => 'Ma source', 'opinion.id' => 'opinion3'],
            'organization:organization1' => ['email' => 'orga1@toto.com'],
            'post:post1' => ['id' => 'post1'],
            'debateArgument:debateArgument1' => ['voteType' => 'FOR'],
            'debateAnonymousVote:debateAnonymousVoteFor1' => ['voteType' => 'FOR'],
            'debateAnonymousArgument:DebateAnonymousArgumentFor1' => ['voteType' => 'FOR', 'published' => true],
            'questionChoice:questionchoice1' => ['label' => 'Athlétisme', 'position' => 1],
            'comment:eventComment1' => ['author.id' => 'user5'],
            'comment:proposalComment1' => ['author.id' => 'user2'],
            'comment:postComment1' => ['author.id' => 'user3'],
            'response:' . $valueResponse->getId() => ['responseType' => 'value', 'question.id' => 1, 'textValue' => 'souhaitable'],
            'response:' . $mediaResponse->getId() => ['responseType' => 'media'],
            'follower:' . $follower->getId() => ['user.id' => 'user1', 'proposal.id' => 'proposal1'],
            'statistics:' . $statistics->getId() => ['nbrOfMessagesSentToAuthor' => 1],
            'participant:participant1' => ['id' => 'participant1'],
            'user:' . $scenario['author'] => ['username' => 'Rebuild contract author', 'enabled' => true],
        ];

        $this->populate();

        foreach ($expected as $documentId => $fields) {
            $this->assertDocumentFields(documentId: $documentId, fields: ['objectType' => explode(separator: ':', string: $documentId, limit: 2)[0]] + $fields);
        }
        $this->assertDocumentsAbsent(documentIds: [
            'proposal:' . $scenario['deleted'],
            'opinion:' . $scenario['unpublished'],
            'vote:' . $scenario['excludedVote'],
            'participant:' . $scenario['emptyParticipant'],
        ]);
    }

    public function testRebuildsExactDependentCountersIncludingZero(): void
    {
        $scenario = $this->prepareScenario();

        $this->populate();

        $this->assertDocumentFields(documentId: 'opinion:' . $scenario['opinion'], fields: [
            'votesCount' => 3, 'votesCountOk' => 1, 'votesCountNok' => 1, 'votesCountMitige' => 1,
        ]);
        $this->assertDocumentFields(documentId: 'opinion:' . $scenario['emptyOpinion'], fields: [
            'votesCount' => 0, 'votesCountOk' => 0, 'votesCountNok' => 0, 'votesCountMitige' => 0,
        ]);
        // Two published opinions and two completed proposals; drafts, incomplete and deleted proposals do not count.
        $this->assertDocumentFields(documentId: 'user:' . $scenario['author'], fields: [
            'totalContributionsCount' => 4, 'totalParticipationsCount' => 4, 'totalVotesCount' => 0,
        ]);
        $this->assertDocumentFields(documentId: 'user:' . $scenario['emptyAuthor'], fields: [
            'totalContributionsCount' => 0, 'totalParticipationsCount' => 0, 'totalVotesCount' => 0,
        ]);

        $container = self::getContainer();
        self::assertSame(3, $container->get(id: VoteSearch::class)->getVotesCountsByOpinion($scenario['opinion'])->getTotalHits());
        $author = $this->entityManager->getRepository(User::class)->find(id: $scenario['author']);
        self::assertSame(4, $container->get(id: ContributionSearch::class)->getSubmissionsByAuthor($author, 'contributions')->getTotalHits());
    }

    public function testSearchesTheRebuiltIndexWithTermsFiltersAndPagination(): void
    {
        $scenario = $this->prepareScenario();

        $this->populate();

        $search = self::getContainer()->get(id: ProposalSearch::class);
        $filters = ['author' => $scenario['author'], 'step' => GlobalId::toGlobalId(type: 'CollectStep', id: 'collectstep1')];
        $orders = ['old'];
        $filters['selectionStep'] = null;
        $firstPage = $search->searchProposals(1, $filters, 0, null, 'Rebuildcontract', $orders);
        self::assertSame(2, $firstPage->getTotalCount());
        self::assertSame([$scenario['first']], $this->entityIds(entities: $firstPage->getEntities()));
        $cursor = ElasticsearchPaginator::encodeCursor(cursor: $firstPage->getCursors()[0]);
        $secondPage = $search->searchProposals(1, $filters, 0, $cursor, 'Rebuildcontract', $orders);
        self::assertSame(2, $secondPage->getTotalCount());
        self::assertSame([$scenario['second']], $this->entityIds(entities: $secondPage->getEntities()));
        $cursor = ElasticsearchPaginator::encodeCursor(cursor: $secondPage->getCursors()[0]);
        self::assertSame([], $search->searchProposals(1, $filters, 0, $cursor, 'Rebuildcontract', $orders)->getEntities());

        $byStatus = $search->searchProposals(10, $filters + ['status' => 'status2'], 0, null, 'Rebuildcontract', $orders);
        self::assertSame(1, $byStatus->getTotalCount());
        self::assertSame([$scenario['second']], $this->entityIds(entities: $byStatus->getEntities()));
        $byReference = $search->searchProposals(10, $filters + ['reference' => '1-900001'], 0, null, null, $orders);
        self::assertSame(1, $byReference->getTotalCount());
        self::assertSame([$scenario['first']], $this->entityIds(entities: $byReference->getEntities()));
        self::assertSame(2, $search->searchProposals(10, $filters + ['restrictedViewerId' => $scenario['author']], 0, null, 'Rebuildcontract', $orders)->getTotalCount());
        self::assertSame(0, $search->searchProposals(10, $filters + ['restrictedViewerId' => $scenario['emptyAuthor']], 0, null, 'Rebuildcontract', $orders)->getTotalCount());
        $wrongStep = ['author' => $scenario['author'], 'step' => GlobalId::toGlobalId(type: 'CollectStep', id: 'collectstep2'), 'selectionStep' => null];
        self::assertSame(0, $search->searchProposals(10, $wrongStep, 0, null, 'Rebuildcontract', $orders)->getTotalCount());
    }

    private function populate(): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();
        self::assertSame(0, $this->index->count(), 'Assertions must read a reconstruction from an empty index, without an ES snapshot.');

        $this->commandTester->execute(input: []);

        self::assertSame(Command::SUCCESS, $this->commandTester->getStatusCode(), $this->commandTester->getDisplay());
    }

    private function populateProject(string $projectId): void
    {
        $tester = new CommandTester(command: (new Application(kernel: self::$kernel))->find(name: 'capco:es:populate-project'));
        $tester->execute(input: ['project-id' => $projectId]);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getDisplay());
    }

    /** @return array<string, string> */
    private function prepareScenario(): array
    {
        $author = $this->createAuthor(username: 'Rebuild contract author');
        $emptyAuthor = $this->createAuthor(username: 'Rebuild contract empty author');
        $unconfirmedAuthor = $this->createAuthor(username: 'Rebuild contract unconfirmed author', emailConfirmed: false);
        $emptyParticipant = (new Participant())->setToken(token: 'index-contract-empty')->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-01'));
        $this->entityManager->persist($emptyParticipant);
        $context = $this->entityManager->getRepository(Opinion::class)->find(id: 'opinion1');
        self::assertNotNull($context);
        $opinions = [];
        foreach (['opinion', 'emptyOpinion', 'unpublished'] as $name) {
            $opinion = (new Opinion())->setTitle(title: 'Rebuild contract ' . $name)->setBody(body: 'Index reconstruction contract')
                ->setAuthor(author: 'unpublished' === $name ? $unconfirmedAuthor : $author)
                ->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-01'))
                ->setConsultation(consultation: $context->getConsultation())->setOpinionType(OpinionType: $context->getOpinionType())
            ;
            if ('unpublished' !== $name) {
                $opinion->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
            }
            $this->entityManager->persist($opinion);
            $opinions[$name] = $opinion;
        }
        $votes = [];
        foreach ([1, 0, -1] as $position => $value) {
            $voter = $this->entityManager->getRepository(User::class)->find(id: 'user' . ($position + 1));
            $vote = (new OpinionVote())->setOpinion(opinion: $opinions['opinion'])->setUser(author: $voter)->setValue($value)->setPublishedAt(new \DateTime(datetime: '2020-01-01'));
            $this->entityManager->persist($vote);
            $votes[] = $vote;
        }
        $excludedVote = (new OpinionVote())->setOpinion(opinion: $opinions['unpublished'])->setUser(author: $author)->setValue(1)->setPublishedAt(new \DateTime(datetime: '2020-01-01'));
        $this->entityManager->persist($excludedVote);

        $proposalContext = $this->entityManager->getRepository(Proposal::class)->find(id: 'proposal1');
        self::assertNotNull($proposalContext);
        $proposals = [];
        foreach (['first', 'second', 'incomplete', 'draft', 'deleted'] as $position => $name) {
            $proposal = (new Proposal())->setTitle(title: 'Rebuildcontract ' . ('first' === $name ? 'orchard' : $name))
                ->setBody(body: 'Index reconstruction contract')->setAuthor(author: $author)->setProposalForm(proposalForm: $proposalContext->getProposalForm())
                ->setReference(reference: 900001 + $position)->setCreatedAt(createdAt: new \DateTime(datetime: '2020-01-0' . ($position + 1)))
                ->setStatus(status: $this->entityManager->getRepository(Status::class)->find(id: 'second' === $name ? 'status2' : 'status1'))
            ;
            if ('draft' === $name) {
                $proposal->setDraft(draft: true);
            } else {
                $proposal->setDraft(draft: false)->setPublishedAt(publishedAt: new \DateTime(datetime: '2020-01-01'));
            }
            if ('deleted' === $name) {
                $proposal->setDeletedAt(deletedAt: new \DateTime(datetime: '2020-02-01'));
            }
            if ('incomplete' === $name) {
                $proposal->setMissingRequirementsStatus();
            }
            $this->entityManager->persist($proposal);
            $proposals[$name] = $proposal;
        }
        $this->entityManager->flush();

        $ids = ['author' => $author->getId(), 'emptyAuthor' => $emptyAuthor->getId(), 'vote' => $votes[0]->getId(), 'excludedVote' => $excludedVote->getId(), 'emptyParticipant' => $emptyParticipant->getId()];
        foreach ($opinions + $proposals as $name => $entity) {
            $ids[$name] = $entity->getId();
        }

        return $ids;
    }

    private function createAuthor(string $username, bool $emailConfirmed = true): User
    {
        $author = (new User())->setUsername(username: $username)->setEmail(email: bin2hex(string: random_bytes(length: 8)) . '@index-contract.test')
            ->setEnabled(enabled: $emailConfirmed)->setConfirmationToken(confirmationToken: $emailConfirmed ? null : 'index-contract-unconfirmed')
        ;
        $this->entityManager->persist($author);

        return $author;
    }

    /** @param array<string, mixed> $fields */
    private function assertDocumentFields(string $documentId, array $fields): void
    {
        $data = $this->index->getDocument(id: $documentId)->getData();
        foreach ($fields as $path => $expected) {
            $value = $data;
            foreach (explode(separator: '.', string: $path) as $key) {
                self::assertIsArray($value, $documentId . ': ' . $path);
                self::assertArrayHasKey($key, $value, $documentId . ': ' . $path);
                $value = $value[$key];
            }
            self::assertSame($expected, $value, $documentId . ': ' . $path);
        }
    }

    /** @param list<string> $documentIds */
    private function assertDocumentsAbsent(array $documentIds): void
    {
        $results = $this->index->search(query: new Query(query: (new Ids())->setIds(ids: $documentIds)));
        $transform = static fn ($result): string => $result->getId();

        $mappedValues = [];

        foreach ($results->getResults() as $key => $result) {
            $mappedValues[$key] = $transform(result: $result);
        }

        self::assertSame([], $mappedValues, 'Excluded documents must not be indexed.');
    }

    /**
     * @param array<object> $entities
     *
     * @return list<string>
     */
    private function entityIds(array $entities): array
    {
        $transform = static fn (object $entity): string => $entity->getId();

        $mappedEntities = [];

        foreach ($entities as $key => $entity) {
            $mappedEntities[$key] = $transform(entity: $entity);
        }

        return array_values(array: $mappedEntities);
    }
}
