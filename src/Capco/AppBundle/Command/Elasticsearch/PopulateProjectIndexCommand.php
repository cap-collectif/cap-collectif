<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\IndexableInterface;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Elasticsearch\ProjectIndexQueries;
use Capco\AppBundle\Entity\Interfaces\ContributionInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Elastica\Query;
use Elastica\Query\BoolQuery;
use Elastica\Query\Nested;
use Elastica\Query\Term;
use Elastica\Query\Terms;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'capco:es:populate-project',
    description: 'Synchronize a project and its related documents in the live Elasticsearch index.'
)]
final class PopulateProjectIndexCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly Indexer $indexer,
        private readonly ProjectIndexQueries $queries,
        private readonly Manager $toggleManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(name: 'project-id', mode: InputArgument::REQUIRED, description: 'The project database ID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        if (!$this->toggleManager->isActive(name: Manager::indexation)) {
            $io->error(message: 'Please enable "indexation" feature to run this command');

            return Command::FAILURE;
        }

        $requestedId = (string) $input->getArgument(name: 'project-id');
        $project = $this->entityManager->find(className: Project::class, id: $requestedId);
        if (null === $project) {
            $io->error(message: sprintf('Project "%s" does not exist.', $requestedId));

            return Command::INVALID;
        }

        $projectId = $project->getId();
        $io->text(message: sprintf('Synchronizing project %s in %s', $projectId, $this->indexer->getIndex()->getName()));
        $this->indexer->withIndexingFiltersDisabled(operation: function () use ($projectId, $output): void {
            $queries = $this->queries->forProject(projectId: $projectId);
            $previousDocuments = $this->findIndexedDocuments(projectId: $projectId);
            $contributors = [User::class => [], Participant::class => []];
            foreach (array_keys(array: $contributors) as $class) {
                $type = $class::getElasticsearchTypeName();
                $contributors[$class] = $previousDocuments[$type] ?? [];
                unset($previousDocuments[$type]);
            }

            $detachedDocuments = $this->findDetachedDocuments(queries: $queries, documents: $previousDocuments);
            $classes = $this->indexer->getClassesToIndex();

            $remember = static function (IndexableInterface $entity) use (&$contributors): void {
                $author = \is_callable(value: [$entity, 'getAuthor']) ? $entity->getAuthor() : null;
                if ($author instanceof User) {
                    $contributors[User::class][$author->getId()] = true;
                }
                if ($author instanceof Participant) {
                    $contributors[Participant::class][$author->getId()] = true;
                }
                $participant = $entity instanceof ContributionInterface ? $entity->getParticipant() : null;
                if ($participant instanceof Participant) {
                    $contributors[Participant::class][$participant->getId()] = true;
                }
            };

            // Both detached and scoped documents may affect counters calculated by later types.
            foreach ($queries as $query) {
                $type = $query->getRootEntities()[0]::getElasticsearchTypeName();
                if (!empty($detachedDocuments[$type])) {
                    $ids = array_keys(array: $detachedDocuments[$type]);
                    $class = $classes[$type];
                    if (Reply::class === $class) {
                        $this->synchronizeDetachedReplyResponses(replyIds: $ids);
                    }
                    $this->synchronizeDetachedDocuments(class: $class, ids: $ids);
                    unset($detachedDocuments[$type]);
                }
                $this->indexer->indexQuery(query: $query, output: $output, onEntity: $remember);
            }

            // The project and contributor counters read contribution documents from the live index.
            $this->indexer->index(entityFQN: Project::class, identifier: $projectId);
            $this->indexer->finishBulk();

            foreach ($contributors as $class => $ids) {
                foreach (array_chunk(array: array_keys(array: $ids), length: 1000) as $batch) {
                    $query = $this->entityManager->getRepository($class)->createQueryBuilder(alias: 'a')
                        ->where(predicates: 'a.id IN (:ids)')
                        ->setParameter(key: 'ids', value: $batch)
                    ;
                    $this->indexer->indexQuery(query: $query, output: $output);
                }
            }
        });

        $io->success(message: 'All project documents are LIVE!');

        return Command::SUCCESS;
    }

    /** @return array<array-key, array<array-key, true>> */
    private function findIndexedDocuments(string $projectId): array
    {
        $projectDocuments = new BoolQuery();
        foreach (['project.id', 'projects.id', 'proposal.project.id', 'opinion.project.id', 'opinionVersion.project.id'] as $field) {
            $projectDocuments->addShould(args: new Term(term: [$field => $projectId]));
        }

        // The saved counters retain former contributors even when their last contribution document was already updated.
        $previousContributors = new BoolQuery();
        foreach (['participationsCountByProject', 'contributionsCountByProject'] as $field) {
            $previousContributors->addShould(args: (new Nested())
                ->setPath(path: $field)
                ->setQuery(query: new Term(term: ["{$field}.project.id" => $projectId])));
        }
        $previousContributors->addFilter(filter: new Terms(field: 'objectType', terms: [
            User::getElasticsearchTypeName(),
            Participant::getElasticsearchTypeName(),
        ]))->setMinimumShouldMatch(minimum: 1);
        $projectDocuments->addShould(args: $previousContributors);

        return $this->findDocumentIdsByType(filter: $projectDocuments);
    }

    /** @return array<array-key, array<array-key, true>> */
    private function findDocumentIdsByType(BoolQuery $filter): array
    {
        $query = (new Query(query: $filter))
            ->setSource(params: false)
            ->setSize(size: 1000)
            ->setTrackTotalHits(trackTotalHits: true)
            ->setSort(sortArgs: ['_doc'])
        ;
        $scroll = $this->indexer->getIndex()->createSearch(query: $query)->scroll();
        $documents = [];

        try {
            foreach ($scroll as $page) {
                foreach ($page as $hit) {
                    [$type, $id] = array_pad(array: explode(separator: ':', string: $hit->getId(), limit: 2), length: 2, value: null);
                    if (null !== $id) {
                        $documents[$type][$id] = true;
                    }
                }
            }
        } finally {
            $scroll->clear();
        }

        return $documents;
    }

    /**
     * @param list<QueryBuilder>                       $queries
     * @param array<array-key, array<array-key, true>> $documents
     *
     * @return array<array-key, array<array-key, true>>
     */
    private function findDetachedDocuments(array $queries, array $documents): array
    {
        foreach ($queries as $query) {
            $type = $query->getRootEntities()[0]::getElasticsearchTypeName();
            if (empty($documents[$type])) {
                continue;
            }

            $ids = (clone $query)->select(select: $query->getRootAliases()[0] . '.id');
            foreach ($ids->getQuery()->toIterable() as $row) {
                unset($documents[$type][$row['id']]);
            }
        }

        return $documents;
    }

    /** @param list<array-key> $replyIds */
    private function synchronizeDetachedReplyResponses(array $replyIds): void
    {
        // Responses store the reply ID. Finish their updates before removing the old project from the reply.
        $type = AbstractResponse::getElasticsearchTypeName();
        foreach (array_chunk(array: $replyIds, length: 1000) as $batch) {
            $filter = (new BoolQuery())
                ->addFilter(filter: new Term(term: ['objectType' => $type]))
                ->addFilter(filter: new Terms(field: 'reply.id', terms: $batch))
            ;
            $responses = $this->findDocumentIdsByType(filter: $filter);
            if (!empty($responses[$type])) {
                $this->synchronizeDetachedDocuments(class: AbstractResponse::class, ids: array_keys(array: $responses[$type]));
            }
        }
    }

    /**
     * @param class-string<IndexableInterface> $class
     * @param list<array-key>                  $ids
     */
    private function synchronizeDetachedDocuments(string $class, array $ids): void
    {
        foreach (array_chunk(array: $ids, length: Indexer::BULK_SIZE) as $batch) {
            foreach ($batch as $id) {
                $this->indexer->index(entityFQN: $class, identifier: $id);
            }
            $this->entityManager->clear();
        }
        $this->indexer->finishBulk();
    }
}
