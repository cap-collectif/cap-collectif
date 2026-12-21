<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Capco\AppBundle\Command\Utils\BooleanCell;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ProjectAbstractStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\GraphQL\InfoResolver;
use Capco\AppBundle\Helper\GraphqlQueryAndCsvHeaderHelper;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\SelectionStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\AppBundle\Utils\Arr;
use Capco\AppBundle\Utils\Text;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CreateCsvFromProposalStepCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    final public const PAPER_VOTES_TOTAL_COUNT_FROM_REPOSITORY = 'paperVotesTotalCountFromRepository';
    final public const PAPER_VOTES_POINTS_TOTAL_COUNT_FROM_REPOSITORY = 'paperVotesPointsTotalCountFromRepository';

    protected const PROPOSALS_PER_PAGE = 10;
    protected const VOTES_PER_PAGE = 150;
    protected const COMMENTS_PER_PAGE = 150;
    protected const NEWS_PER_PAGE = 70;
    protected const REPORTINGS_PER_PAGE = 100;

    protected const COMMENT_INFOS_FRAGMENT = <<<'EOF'
        fragment commentInfos on Comment {
          id
          body
          parent {
            id
          }
          createdAt
          publishedAt
          updatedAt
          author {
            ... authorInfos
          }
          pinned
          publicationStatus
          votes {
            totalCount
            pageInfo {
              startCursor
              endCursor
              hasNextPage
            }
            edges {
              node {
                 ... commentVoteInfos
              }
            }
          }
          reportings {
            totalCount
            pageInfo {
              startCursor
              endCursor
              hasNextPage
            }
            edges {
              cursor
              node {
                ... reportingInfos
              }
            }
          }
          kind
          answers {
              id
              body
              parent {
                id
              }
              createdAt
              publishedAt
              updatedAt
              author {
                ... authorInfos
              }
              pinned
              publicationStatus
              votes {
                totalCount
                pageInfo {
                  startCursor
                  endCursor
                  hasNextPage
                }
                edges {
                  node {
                    ... commentVoteInfos
                  }
                }
              }
              reportings {
                totalCount
                pageInfo {
                  startCursor
                  endCursor
                  hasNextPage
                }
                edges {
                  cursor
                  node {
                    ... reportingInfos
                  }
                }
              }
              kind
          }
        }
        EOF;
    protected const PROPOSAL_VOTE_INFOS_FRAGMENT = <<<'EOF'
        fragment proposalVoteInfos on ProposalVote {
          __typename
          id
          createdAt
          publishedAt
          published
          ...on ProposalVote {
              isAccounted
              anonymous
              ranking
                author {
                ... authorInfos
              }
          }
        }
        EOF;
    protected const COMMENT_VOTE_INFOS_FRAGMENT = <<<'EOF'
        fragment voteInfos on CommentVote{
          id
          createdAt
          publishedAt
          author {
            ... authorInfos
          }
        }
        EOF;
    protected const REPORTING_INFOS_FRAGMENT = <<<'EOF'
        fragment reportingInfos on Reporting {
          id
          author {
            ... authorInfos
          }
          type
          bodyText
          createdAt
        }
        EOF;
    protected const COMMENT_VOTE_INFOS = <<<'EOF'
        fragment commentVoteInfos on CommentVote {
          id
          createdAt
          publishedAt
          kind
          author {
            ... authorInfos
          }
        }
        EOF;
    protected const PROPOSAL_HEADER = [
        'proposal_id' => 'id',
        'proposal_reference' => 'reference',
        'proposal_title' => 'title',
        // Only published votes apparently
        'proposal_votes_totalCount' => '',
        'proposal_votes_digitalCount' => 'allVotes.totalCount',
        'proposal_votes_paperCount' => 'paperVotesTotalCount',
        'proposal_votes_totalPointsCount' => '',
        'proposal_votes_digitalPointsCount' => 'allVotes.totalPointsCount',
        'proposal_votes_paperPointsCount' => 'paperVotesTotalPointsCount',
        'proposal_createdAt' => 'createdAt',
        'proposal_publishedAt' => 'publishedAt',
        'proposal_updatedAt' => 'updatedAt',
        'proposal_publicationStatus' => 'publicationStatus',
        'proposal_undraftAt' => 'undraftAt',
        'proposal_trashedAt' => 'trashedAt',
        'proposal_trashedReason' => 'trashedReason',
        'proposal_moderatedBy' => 'moderatedBy.email',
        'proposal_link' => 'url',
        'proposal_author_id' => 'author.id',
        'proposal_author_username' => 'author.username',
        'proposal_author_isEmailConfirmed' => 'author.isEmailConfirmed',
        'proposal_author_email' => 'author.email',
        'proposal_author_userType_id' => 'author.userType.id',
        'proposal_author_userType_name' => 'author.userType.name',
        'proposal_status_name' => 'status.name',
        'proposal_estimation' => 'estimation',
        'proposal_category_name' => 'category.name',
        'proposal_theme_title' => 'theme.title',
        'proposal_formattedAddress' => 'address.formatted',
        'proposal_address_lat' => 'address.lat',
        'proposal_address_lng' => 'address.lng',
        'proposal_district_name' => 'district.name',
        'proposal_illustration' => 'media.url',
        'proposal_summary' => 'summary',
        'proposal_description' => 'bodyText',
        'proposal_officialResponse' => 'officialResponse.body',
    ];

    protected const COLUMN_MAPPING_EXCEPT_PROPOSAL_HEADER = [
        // votes
        'proposal_votes_id' => 'vote.id',
        'proposal_votes_ranking' => 'vote.ranking',
        'proposal_votes_createdAt' => 'vote.createdAt',
        'proposal_votes_publishedAt' => 'vote.publishedAt',
        'proposal_votes_published' => 'vote.published',
        'proposal_votes_accounted' => 'vote.isAccounted',
        'proposal_votes_anonymous' => 'vote.anonymous',
        'proposal_votes_author_id' => 'vote.author.id',
        'proposal_votes_author_username' => 'vote.author.username',
        'proposal_votes_author_isEmailConfirmed' => 'vote.author.isEmailConfirmed',
        'proposal_votes_author_isPhoneConfirmed' => 'vote.author.phoneConfirmed',
        'proposal_votes_author_userType_id' => 'vote.author.userType.id',
        'proposal_votes_author_userType_name' => 'vote.author.userType.name',
        // comments
        'proposal_comments_id' => 'comment.id',
        'proposal_comments_body' => 'comment.body',
        'proposal_comments_createdAt' => 'comment.createdAt',
        'proposal_comments_publishedAt' => 'comment.publishedAt',
        'proposal_comments_updatedAt' => 'comment.updatedAt',
        'proposal_comments_author_id' => 'comment.author.id',
        'proposal_comments_author_username' => 'comment.author.username',
        'proposal_comments_author_isEmailConfirmed' => 'comment.author.isEmailConfirmed',
        'proposal_comments_author_userType_id' => 'comment.author.userType.id',
        'proposal_comments_author_userType_name' => 'comment.author.userType.name',
        'proposal_comments_author_email' => 'comment.author.email',
        'proposal_comments_pinned' => 'comment.pinned',
        'proposal_comments_publicationStatus' => 'comment.publicationStatus',
        // comment vote
        'proposal_comments_vote_id' => 'comment_vote.id',
        'proposal_comments_vote_createdAt' => 'comment_vote.createdAt',
        'proposal_comments_vote_publishedAt' => 'comment_vote.publishedAt',
        'proposal_comments_vote_author_id' => 'comment_vote.author.id',
        'proposal_comments_vote_author_username' => 'comment_vote.author.username',
        'proposal_comments_vote_author_isEmailConfirmed' => 'comment_vote.author.isEmailConfirmed',
        'proposal_comments_vote_author_userType_id' => 'comment_vote.author.userType.id',
        'proposal_comments_vote_author_userType_name' => 'comment_vote.author.userType.name',
        // news
        'proposal_news_id' => 'new.id',
        'proposal_news_title' => 'new.title',
        'proposal_news_themes' => 'new.relatedContent',
        'proposal_news_linkedProjects' => 'new.relatedContent',
        'proposal_news_linkedProposal' => 'new.relatedContent',
        'proposal_news_createdAt' => 'new.createdAt',
        'proposal_news_updatedAt' => 'new.updatedAt',
        'proposal_news_publishedAt' => 'new.publishedAt',
        'proposal_news_publicationStatus' => 'new.publicationStatus',
        'proposal_news_commentable' => 'new.commentable',
        'proposal_news_displayedOnBlog' => 'new.displayedOnBlog',
        'proposal_news_authors_id' => 'new.authors.id',
        'proposal_news_authors_username' => 'new.authors.username',
        'proposal_news_authors_isEmailConfirmed' => 'new.authors.isEmailConfirmed',
        'proposal_news_authors_userType_id' => 'new.authors.userType.id',
        'proposal_news_authors_userType_name' => 'new.authors.userType.name',
        // news comment
        'proposal_news_comments_id' => 'news_comment.id',
        'proposal_news_comments_body' => 'news_comment.body',
        'proposal_news_comments_parent' => 'news_comment.parent',
        'proposal_news_comments_createdAt' => 'news_comment.createdAt',
        'proposal_news_comments_publishedAt' => 'news_comment.publishedAt',
        'proposal_news_comments_updatedAt' => 'news_comment.updatedAt',
        'proposal_news_comments_author_id' => 'news_comment.author.id',
        'proposal_news_comments_author_username' => 'news_comment.author.username',
        'proposal_news_comments_author_isEmailConfirmed' => 'news_comment.author.isEmailConfirmed',
        'proposal_news_comments_author_userType_id' => 'news_comment.author.userType.id',
        'proposal_news_comments_author_userType_name' => 'news_comment.author.userType.name',
        'proposal_news_comments_author_email' => 'news_comment.author.email',
        'proposal_news_comments_pinned' => 'news_comment.pinned',
        'proposal_news_comments_publicationStatus' => 'news_comment.publicationStatus',
        // news comment vote
        'proposal_news_comments_vote_id' => 'news_comment_vote.id',
        'proposal_news_comments_vote_createdAt' => 'news_comment_vote.createdAt',
        'proposal_news_comments_vote_publishedAt' => 'news_comment_vote.publishedAt',
        'proposal_news_comments_vote_author_id' => 'news_comment_vote.author.id',
        'proposal_news_comments_vote_author_username' => 'news_comment_vote.author.username',
        'proposal_news_comments_vote_author_isEmailConfirmed' => 'news_comment_vote.author.isEmailConfirmed',
        'proposal_news_comments_vote_author_userType_id' => 'news_comment_vote.author.userType.id',
        'proposal_news_comments_vote_author_userType_name' => 'news_comment_vote.author.userType.name',
        // news comments reportings
        'proposal_news_comments_reportings_id' => 'news_comment_reporting.id',
        'proposal_news_comments_reportings_createdAt' => 'news_comment_reporting.createdAt',
        'proposal_news_comments_reportings_author_id' => 'news_comment_reporting.author.id',
        'proposal_news_comments_reportings_author_username' => 'news_comment_reporting.author.username',
        'proposal_news_comments_reportings_author_isEmailConfirmed' => 'news_comment_reporting.author.isEmailConfirmed',
        'proposal_news_comments_reportings_author_userType_id' => 'news_comment_reporting.author.userType.id',
        'proposal_news_comments_reportings_author_userType_name' => 'news_comment_reporting.author.userType.name',
        // reporting
        'proposal_reportings_id' => 'reporting.id',
        'proposal_reportings_body' => 'reporting.bodyText',
        'proposal_reportings_createdAt' => 'reporting.createdAt',
        'proposal_reportings_author_id' => 'reporting.author.id',
        'proposal_reportings_author_username' => 'reporting.author.username',
        'proposal_reportings_author_isEmailConfirmed' => 'reporting.author.isEmailConfirmed',
        'proposal_reportings_author_userType_id' => 'reporting.author.userType.id',
        'proposal_reportings_author_userType_name' => 'reporting.author.userType.name',
    ];
    protected $writer;
    protected $infoResolver;
    protected $currentData;

    /** @var CollectStep */
    protected $currentStep;
    protected $headersMap = [];

    protected $proposalHeaderMap = [];

    protected static $defaultName = 'capco:export:proposalStep';
    private readonly string $projectRootDir;

    public function __construct(
        protected Executor $executor,
        ExportUtils $exportUtils,
        protected ProjectRepository $projectRepository,
        GraphQlAclListener $listener,
        private readonly SelectionStepRepository $selectionStepRepository,
        private readonly CollectStepRepository $collectStepRepository,
        protected Manager $toggleManager,
        protected LoggerInterface $logger,
        private readonly ConnectionTraversor $connectionTraversor,
        string $projectRootDir,
        private readonly ProposalRepository $proposalRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
        $listener->disableAcl();
        $this->infoResolver = new InfoResolver();
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    /**
     * @param mixed $repository
     */
    public function loopOverSteps(
        int $limit,
        int $offset,
        InputInterface $input,
        OutputInterface $output,
        AbstractStepRepository $repository
    ): void {
        $steps = $repository->getPaginator(limit: $limit, offset: $offset);
        $counter = $steps->count();

        while ($offset < $counter) {
            foreach ($steps as $step) {
                $project = $step ? $step->getProject() : null;

                if ($project) {
                    $this->proceedExport(project: $project, step: $step, input: $input, output: $output);
                }
            }

            $offset += $limit;
            $steps = $repository->getPaginator(limit: $limit, offset: $offset);
        }
    }

    public function proceedExport(Project $project, AbstractStep $step, InputInterface $input, OutputInterface $output): array
    {
        $isProjectAdmin = $project->getOwner() instanceof User && $project->getOwner()->isOnlyProjectAdmin();
        $belongsToOrga = $project->getOwner() instanceof Organization;
        $ownerNotAdmin = $isProjectAdmin || $belongsToOrga;

        $fileName = self::getFilename(selectionStep: $step, extension: '.csv', ownerNotAdmin: $ownerNotAdmin);
        $this->currentStep = $step;
        $this->generateSheet(step: $this->currentStep, input: $input, output: $output, fileName: $fileName, ownerNotAdmin: $ownerNotAdmin);
        $this->executeSnapshot(input: $input, output: $output, id: $fileName);
        $this->printMemoryUsage(output: $output);

        if ($ownerNotAdmin) {
            $fileName = self::getFilename(selectionStep: $step);
            $this->generateSheet(step: $this->currentStep, input: $input, output: $output, fileName: $fileName);
        }

        return [$input, $output];
    }

    public function sanitizeResponses(array &$proposal): void
    {
        if (isset($proposal['responses'])) {
            /** @var array<int, array<string, mixed>> $responses */
            $responses = $proposal['responses'];
            foreach ($responses as $index => $response) {
                if ('section' === $response['question']['kind']) {
                    unset($responses[$index]);
                }
            }
            $responses = array_values(array: $responses);
            $proposal['responses'] = $responses;
        }
    }

    public function isSubdataBlocColumn(string $haystack, string $needle): bool
    {
        $i = 0;
        if (\strlen(string: $needle) > \strlen(string: $haystack)) {
            return false;
        }
        while ($i < \strlen(string: $needle)) {
            if ($needle[$i] !== $haystack[$i]) {
                return false;
            }
            ++$i;
        }

        return true;
    }

    public static function getFilename(
        AbstractStep $selectionStep,
        string $extension = '.csv',
        bool $ownerNotAdmin = false
    ): string {
        return self::getShortenedFilename(
            filename: sprintf(
                '%s_%s',
                $selectionStep->getProject()
                    ? $selectionStep->getProject()->getSlug()
                    : $selectionStep->getId(),
                $selectionStep->getSlug()
            ),
            extension: $extension,
            projectAdmin: $ownerNotAdmin
        );
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setDescription(description: 'Create csv file from step which have proposals')->addArgument(
            name: 'projectId',
            mode: InputArgument::OPTIONAL,
            description: 'The ID of the project'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->toggleManager->isActive(name: 'export')) {
            $output->writeln(messages: 'Please enable "export" feature to run this command');

            return 1;
        }

        $projectId = $input->getArgument(name: 'projectId');

        if ($projectId) {
            $project = $this->getProject(projectId: $projectId);

            if (!$project) {
                $output->writeln(messages: sprintf('Project can\'t be found. Please check if the projectId %s is correct. ', $projectId));

                return 1;
            }

            $steps = $project->getSteps()->map(func: function (ProjectAbstractStep $projectAbstractStep) {
                $step = $projectAbstractStep->getStep();

                if ($step instanceof SelectionStep || $step instanceof CollectStep) {
                    return $step;
                }

                return null;
            });

            foreach ($steps as $step) {
                $this->proceedExport(project: $project, step: $step, input: $input, output: $output);
            }
        } else {
            $offset = 0;
            $limit = 5;

            $this->loopOverSteps(limit: $limit, offset: $offset, input: $input, output: $output, repository: $this->collectStepRepository);

            $this->loopOverSteps(limit: $limit, offset: $offset, input: $input, output: $output, repository: $this->selectionStepRepository);
        }

        return 0;
    }

    protected function generateSheet(
        AbstractStep $step,
        InputInterface $input,
        OutputInterface $output,
        string $fileName,
        bool $ownerNotAdmin = false
    ): void {
        if (!isset($this->currentData['data']) && isset($this->currentData['error'])) {
            $this->logger->error(message: 'GraphQL Query Error: ' . $this->currentData['error']);
            $this->logger->info(message: 'GraphQL query: ' . json_encode(value: $this->currentData));
        }

        $proposalsQuery = $this->getContributionsGraphQLQueryByProposalStep(
            proposalStep: $this->currentStep,
            ownerNotAdmin: $ownerNotAdmin
        );
        $proposals = $this->executor
            ->execute(schemaName: 'internal', request: [
                'query' => $proposalsQuery,
                'variables' => [],
            ])
            ->toArray()
        ;

        $totalCount = Arr::path(array: $proposals, path: 'data.node.proposals.totalCount');

        $this->writer = WriterFactory::create(writerType: Type::CSV, delimiter: $input->getOption(name: 'delimiter'));

        try {
            $this->writer->openToFile(
                outputFilePath: sprintf('%s/public/export/%s', $this->projectRootDir, $fileName)
            );

            if ($totalCount > 0) {
                $output->writeln(messages: '<info>Importing ' . $totalCount . ' proposals...</info>');

                $this->headersMap = $this->createHeadersMap(proposals: $proposals, ownerNotAdmin: $ownerNotAdmin);
                $this->writer->addRow(
                    row: WriterEntityFactory::createRowFromArray(
                        cellValues: array_merge(['contribution_type'], array_keys(array: $this->headersMap))
                    )
                );
                $progress = new ProgressBar(output: $output, max: (int) $totalCount);
                $this->connectionTraversor->traverse(
                    data: $proposals,
                    path: 'proposals',
                    callback: function ($edge) use ($step, $progress, $output) {
                        $proposal = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                        $this->addProposalRow(proposal: $proposal, step: $step, output: $output);
                        $progress->advance();
                    },
                    renewalQuery: fn ($pageInfo) => $this->getContributionsGraphQLQueryByProposalStep(
                        proposalStep: $this->currentStep,
                        ownerNotAdmin: $ownerNotAdmin,
                        proposalAfter: $pageInfo['endCursor']
                    )
                );

                $progress->clear();
            } else {
                // Add the header in CSV.
                $this->writer->addRow(
                    row: WriterEntityFactory::createRowFromArray(
                        cellValues: array_merge(
                            ['contribution_type'],
                            array_merge(
                                array_keys(array: self::PROPOSAL_HEADER),
                                array_keys(array: self::COLUMN_MAPPING_EXCEPT_PROPOSAL_HEADER)
                            )
                        )
                    )
                );

                $output->writeln(
                    messages: "<info>No proposal found for step '"
                        . $step->getTitle()
                        . "' in project '"
                        . $step->getProject()->getTitle()
                        . "'</info>"
                );
            }

            $this->writer->close();
        } catch (IOException $e) {
            $this->logger->error(message: $e);
        }

        $output->writeln(messages: 'The export file "' . $fileName . '" has been created.');
    }

    protected function extractRowFromResponse(string $columnName, array $questions): ?string
    {
        foreach ($questions as $question) {
            if (isset($question['question']) && $question['question']['title'] === $columnName) {
                if (isset($question['formattedValue'])) {
                    return Text::cleanNewline(value: $question['formattedValue']);
                }
                if (isset($question['medias'])) {
                    $urls = [];

                    foreach ($question['medias'] as $key => $media) {
                        $urls[$key] = $media['url'];
                    }

                    return implode(separator: ', ', array: $urls);
                }

                return '';
            }
        }

        return null;
    }

    protected function handleProposalValues(
        array $proposal,
        string $columnName,
        string $path,
        array &$row
    ): void {
        $arr = explode(separator: '.', string: $path);
        if ('responses' === $arr[0]) {
            $val = isset($proposal['responses'])
                ? $this->extractRowFromResponse(columnName: $columnName, questions: $proposal['responses'])
                : '';
            $row[] = $val;
        } elseif ('evaluation' === $arr[0] && 'responses' === $arr[1]) {
            $val = isset($proposal['evaluation']['responses'])
                ? $this->extractRowFromResponse(columnName: $columnName, questions: $proposal['evaluation']['responses'])
                : '';
            $row[] = $val;
        } elseif ('reference' === $arr[0]) {
            $row[] = '"' . $proposal['reference'] . '"';
        } elseif ('proposal_votes_paperPointsCount' === $columnName) {
            $row[] = $proposal[self::PAPER_VOTES_POINTS_TOTAL_COUNT_FROM_REPOSITORY];
        } elseif ('proposal_votes_paperCount' === $columnName) {
            $row[] = $proposal[self::PAPER_VOTES_TOTAL_COUNT_FROM_REPOSITORY];
        } elseif ('proposal_votes_totalCount' === $columnName) {
            $row[] = $proposal[self::PAPER_VOTES_TOTAL_COUNT_FROM_REPOSITORY] + $proposal['allVotes']['totalCount'];
        } elseif ('proposal_votes_totalPointsCount' === $columnName) {
            $row[]
                = $proposal['paperVotesTotalPointsCount'] + $proposal['allVotes']['totalPointsCount'];
        } else {
            $val = $proposal;
            foreach ($arr as $a) {
                if (\is_object(value: $val)) {
                    $val = (array) $val;
                }
                if (\is_array(value: $val) && isset($val[$a])) {
                    $val = $val[$a];
                } else {
                    $val = '';

                    break;
                }
            }
            if (\is_bool(value: $val)) {
                $val = BooleanCell::toString(value: $val);
            }
            $row[] = $val;
        }
    }

    protected function reportingQuery(array $proposal, OutputInterface $output): void
    {
        $totalCount = $proposal['reportings']['totalCount'];
        if ($totalCount > 0) {
            $progress = new ProgressBar(output: $output, max: (int) $totalCount);
            $output->writeln(
                messages: "<info>Importing {$totalCount} reportings for proposal "
                    . $proposal['title']
                    . '</info>'
            );

            $this->connectionTraversor->traverse(
                data: $proposal,
                path: 'reportings',
                callback: function ($edge) use ($proposal, $progress) {
                    $report = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                    $this->addProposalReportRow(report: $report, proposal: $proposal);
                    $progress->advance();
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalReportingsGraphQLQuery(
                    proposalId: $proposal['id'],
                    reportingsAfter: $pageInfo['endCursor']
                )
            );
            $progress->clear();
        }
    }

    protected function voteQuery(array $proposal, OutputInterface $output): void
    {
        $totalCount = $proposal['votes']['totalCount'];
        if ($totalCount > 0) {
            $progress = new ProgressBar(output: $output, max: (int) $totalCount);

            $output->writeln(
                messages: "<info>Importing {$totalCount} votes for proposal " . $proposal['title'] . '</info>'
            );

            $this->connectionTraversor->traverse(
                data: $proposal,
                path: 'votes',
                callback: function ($edge) use ($proposal, $progress) {
                    $vote = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                    $this->addProposalVotesRow(vote: $vote, proposal: $proposal);
                    $progress->advance();
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalVotesGraphQLQuery(
                    proposalId: $proposal['id'],
                    stepId: $this->currentStep->getId(),
                    votesAfter: $pageInfo['endCursor']
                )
            );
            $progress->clear();
        }
    }

    protected function commentQuery(array $proposal, OutputInterface $output): void
    {
        $totalCount = $proposal['comments']['totalCount'];

        if ($totalCount > 0) {
            $progress = new ProgressBar(output: $output, max: (int) $totalCount);

            $output->writeln(
                messages: "<info>Importing {$totalCount} comments for proposal "
                    . $proposal['title']
                    . '</info>'
            );
            $this->connectionTraversor->traverse(
                data: $proposal,
                path: 'comments',
                callback: function ($edge) use ($proposal, $progress) {
                    $comment = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                    $this->addProposalCommentRow(comment: $comment, proposal: $proposal);
                    if (!empty($comment['answers'])) {
                        foreach ($comment['answers'] as $answer) {
                            $this->addProposalCommentRow(comment: $answer, proposal: $proposal);
                        }
                    }
                    $progress->advance();
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalCommentsGraphQLQuery(
                    proposalId: $proposal['id'],
                    commentsAfter: $pageInfo['endCursor']
                )
            );
            $progress->clear();
        }
    }

    protected function newsQuery(array $proposal, OutputInterface $output): void
    {
        $totalCount = $proposal['news']['totalCount'];
        if ($totalCount > 0) {
            $progress = new ProgressBar(output: $output, max: (int) $totalCount);

            $output->writeln(
                messages: "<info>Importing {$totalCount} news for proposal " . $proposal['title'] . '</info>'
            );

            $this->connectionTraversor->traverse(
                data: $proposal,
                path: 'news',
                callback: function ($edge) use ($proposal, $progress) {
                    if ($edge) {
                        $news = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                        $this->addProposalNewsRow(news: $news, proposal: $proposal, proposalNewsCursor: $edge['cursor']);
                    }
                    $progress->advance();
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalNewsGraphQLQuery(
                    proposalId: $proposal['id'],
                    newsAfter: $pageInfo['endCursor']
                )
            );

            $progress->clear();
        }
    }

    protected function addProposalRow(array $proposal, AbstractStep $step, OutputInterface $output): void
    {
        $this->sanitizeResponses(proposal: $proposal);

        // we need to count paperVotes by accessing repository directly, because we can not bypass the acess restriction in graphql field when exporting
        // see https://github.com/cap-collectif/platform/issues/16305#issuecomment-1766033783
        $id = GlobalId::fromGlobalId(globalId: $proposal['id'])['id'];
        $proposal[self::PAPER_VOTES_TOTAL_COUNT_FROM_REPOSITORY] = $this->proposalRepository->countPaperVotes(proposalId: $id, stepId: $step->getId());
        $proposal[self::PAPER_VOTES_POINTS_TOTAL_COUNT_FROM_REPOSITORY] = $this->proposalRepository->countPaperVotesPoints(proposalId: $id, stepId: $step->getId());

        $row = ['proposal'];
        foreach ($this->headersMap as $columnName => $path) {
            $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
        }
        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));

        $this->reportingQuery(proposal: $proposal, output: $output);

        $this->voteQuery(proposal: $proposal, output: $output);

        $this->commentQuery(proposal: $proposal, output: $output);

        $this->newsQuery(proposal: $proposal, output: $output);
    }

    protected function addProposalReportRow(array $report, array $proposal): void
    {
        $this->addDataBlock(type: 'proposalReporting', submodulePath: 'reporting', entity: $report, proposal: $proposal);
    }

    protected function addDataBlock(
        string $type,
        string $submodulePath,
        array $entity,
        array $proposal
    ): void {
        $row = [$type];
        foreach ($this->headersMap as $columnName => $path) {
            if (isset($this->proposalHeaderMap[$columnName])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);

                continue;
            }
            if (!$this->isSubdataBlocColumn(haystack: $path, needle: "{$submodulePath}.")) {
                $row[] = '';

                continue;
            }
            $arr = explode(separator: '.', string: substr(string: (string) $path, offset: \strlen(string: "{$submodulePath}.")));
            $val = $entity;
            foreach ($arr as $a) {
                if (isset($val[$a])) {
                    if ('ranking' === $a) {
                        $val = $val[$a] + 1;
                    } else {
                        $val = $val[$a];
                    }
                } else {
                    $val = '';

                    break;
                }
            }
            if (\is_bool(value: $val)) {
                $val = BooleanCell::toString(value: $val);
            }
            $row[] = $val;
        }
        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    protected function addProposalVotesRow(array $vote, array $proposal): void
    {
        $type
            = 'ProposalVote' === $vote['__typename'] ? 'proposalVote' : 'proposalAnonymousVote';
        $this->addDataBlock(type: $type, submodulePath: 'vote', entity: $vote, proposal: $proposal);
    }

    protected function addProposalNewsRow(
        array $news,
        array $proposal,
        string $proposalNewsCursor
    ): void {
        $row = ['proposalNews'];
        foreach ($this->headersMap as $columnName => $path) {
            if (isset($this->proposalHeaderMap[$columnName])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);

                continue;
            }
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'new.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'new.'));
                $this->handleProposalNewsValues(news: $news, columnName: $columnName, columnPath: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));

        $this->connectionTraversor->traverse(
            data: $news,
            path: 'comments',
            callback: function ($edge) use ($proposal, $news, $proposalNewsCursor) {
                $comment = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                $this->addProposalNewsCommentRow(
                    comment: $comment,
                    proposal: $proposal,
                    news: $news,
                    proposalNewsCursor: $proposalNewsCursor,
                    proposalNewsCommentCursor: $edge['cursor']
                );
            },
            renewalQuery: fn ($pageInfo) => $this->getProposalNewsGraphQLQuery(
                proposalId: $proposal['id'],
                newsAfter: $proposalNewsCursor,
                commentsAfter: $pageInfo['endCursor']
            )
        );
    }

    protected function addProposalNewsCommentRow(
        array $comment,
        array $proposal,
        array $news,
        string $proposalNewsCursor,
        string $proposalNewsCommentCursor
    ): void {
        $row = ['proposalNewsComment'];
        foreach ($this->headersMap as $columnName => $path) {
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif (isset($this->proposalHeaderMap[$path])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'new.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'new.'));
                $this->handleProposalNewsValues(news: $news, columnName: $columnName, columnPath: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));

        $this->connectionTraversor->traverse(
            data: $comment,
            path: 'votes',
            callback: function ($edge) use ($proposal, $news, $comment) {
                $vote = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                $this->addProposalNewsCommentVoteRow(vote: $vote, comment: $comment, proposal: $proposal, news: $news);
            },
            renewalQuery: fn ($pageInfo) => $this->getProposalNewsGraphQLQuery(
                proposalId: $proposal['id'],
                newsAfter: $proposalNewsCursor,
                commentsAfter: $proposalNewsCommentCursor,
                votesAfter: $pageInfo['endCursor']
            )
        );

        $this->connectionTraversor->traverse(
            data: $comment,
            path: 'reportings',
            callback: function ($edge) use ($proposal, $news, $comment) {
                $report = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                $this->addProposalNewsCommentReportingRow(report: $report, comment: $comment, proposal: $proposal, news: $news);
            },
            renewalQuery: fn ($pageInfo) => $this->getProposalNewsGraphQLQuery(
                proposalId: $proposal['id'],
                newsAfter: $proposalNewsCursor,
                commentsAfter: $proposalNewsCommentCursor,
                votesAfter: null,
                reportingsAfter: $pageInfo['endCursor']
            )
        );
    }

    protected function addProposalNewsCommentVoteRow(
        array $vote,
        array $comment,
        array $proposal,
        array $news
    ): void {
        $row = ['proposalNewsCommentVote'];
        foreach ($this->headersMap as $path => $columnName) {
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment_vote.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment_vote.'));
                $value = Arr::path(array: $vote, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif (isset($this->proposalHeaderMap[$path])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'new.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'new.'));
                $this->handleProposalNewsValues(news: $news, columnName: $columnName, columnPath: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    protected function addProposalNewsCommentReportingRow(
        array $report,
        array $comment,
        array $proposal,
        array $news
    ): void {
        $row = ['proposalNewsCommentReporting'];

        foreach ($this->headersMap as $path => $columnName) {
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment_reporting.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment_reporting.'));
                $value = Arr::path(array: $report, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment_vote.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment_vote.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'new.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'new.'));
                $this->handleProposalNewsValues(news: $news, columnName: $columnName, columnPath: $path, row: $row);
            } elseif (isset($this->proposalHeaderMap[$path])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    protected function addProposalCommentRow(array $comment, array $proposal): void
    {
        $this->addDataBlock(type: $comment['kind'] ?: '', submodulePath: 'comment', entity: $comment, proposal: $proposal);

        $commentVotesQuery = $this->getProposalCommentVotesGraphQLQuery(commentId: $comment['id']);
        $commentWithVotes = $this->executor
            ->execute(schemaName: 'internal', request: [
                'query' => $commentVotesQuery,
                'variables' => [],
            ])
            ->toArray()
        ;

        if ($comment['reportings']['totalCount'] > 0) {
            $this->connectionTraversor->traverse(
                data: $comment,
                path: 'reportings',
                callback: function ($edge) use ($proposal, $comment) {
                    $report = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                    $this->addProposalCommentReportRow(report: $report, proposal: $proposal, comment: $comment);
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalCommentReportingsGraphQLQuery(
                    commentId: $comment['id'],
                    reportsAfter: $pageInfo['endCursor']
                )
            );
        }
        if ($comment['votes']['totalCount'] > 0) {
            $this->connectionTraversor->traverse(
                data: $commentWithVotes,
                path: 'votes',
                callback: function ($edge) use ($proposal, $comment) {
                    $vote = $edge['node'] && \is_array(value: $edge['node']) ? $edge['node'] : [];
                    $this->addProposalCommentVotesRow(vote: $vote, proposal: $proposal, comment: $comment);
                },
                renewalQuery: fn ($pageInfo) => $this->getProposalCommentVotesGraphQLQuery(
                    commentId: $comment['id'],
                    votesAfter: $pageInfo['endCursor']
                )
            );
        }
    }

    protected function addProposalCommentReportRow(
        array $report,
        array $proposal,
        array $comment
    ): void {
        $row = ['proposalCommentReporting'];

        foreach ($this->headersMap as $path => $columnName) {
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'reporting.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment_reporting.'));
                $value = Arr::path(array: $report, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'news_comment.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'news_comment.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif (isset($this->proposalHeaderMap[$path])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    protected function addProposalCommentVotesRow(
        array $vote,
        array $proposal,
        array $comment
    ): void {
        $row = ['proposalCommentVote'];
        foreach ($this->headersMap as $path => $columnName) {
            if ($this->isSubdataBlocColumn(haystack: $path, needle: 'comment_vote.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'comment_vote.'));
                $value = Arr::path(array: $vote, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif ($this->isSubdataBlocColumn(haystack: $path, needle: 'comment.')) {
                $path = substr(string: (string) $path, offset: \strlen(string: 'comment.'));
                $value = Arr::path(array: $comment, path: $path);
                $row[] = $this->exportUtils->parseCellValue(value: $value);
            } elseif (isset($this->proposalHeaderMap[$path])) {
                $this->handleProposalValues(proposal: $proposal, columnName: $columnName, path: $path, row: $row);
            } else {
                $row[] = '';
            }
        }

        $this->writer->addRow(WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    protected function extractValueFromArray(string $name, array $news, $path)
    {
        $related = Arr::path(array: $news, path: $path);
        $object = [];

        foreach (array_filter(array: $related, callback: fn ($item) => $name === $item['__typename']) as $key => $node) {
            $object[$key] = $node['title'];
        }

        return implode(separator: '', array: $object);
    }

    protected function handleProposalNewsValues(
        array $news,
        $columnName,
        string $columnPath,
        array &$row
    ): void {
        if (str_contains(haystack: (string) $columnName, needle: 'authors')) {
            $paths = explode(separator: '.', string: $columnPath);
            array_shift(array: $paths);
            $path = implode(separator: '.', array: $paths);
            $values = [];
            foreach (Arr::path(array: $news, path: 'authors') as $author) {
                $values[] = Arr::path(array: $author, path: $path);
            }
            $row[] = $this->exportUtils->parseCellValue(value: implode(separator: ', ', array: $values));
        } elseif ('proposal_news_linkedProposal' === $columnName) {
            $row[] = $this->extractValueFromArray(name: 'Proposal', news: $news, path: $columnPath);
        } elseif ('proposal_news_linkedProjects' === $columnName) {
            $row[] = $this->extractValueFromArray(name: 'Project', news: $news, path: $columnPath);
        } elseif ('proposal_news_themes' === $columnName) {
            $row[] = $this->extractValueFromArray(name: 'Theme', news: $news, path: $columnPath);
        } else {
            $value = Arr::path(array: $news, path: $columnPath);
            $row[] = $this->exportUtils->parseCellValue(value: $value);
        }
    }

    protected function createHeadersMap(array $proposals, bool $ownerNotAdmin = false): array
    {
        $questionNumber = 0;

        $headers = self::PROPOSAL_HEADER;
        $columnMappingExceptProposalHeader = self::COLUMN_MAPPING_EXCEPT_PROPOSAL_HEADER;
        if ($ownerNotAdmin) {
            $excludedHeaders = ['proposal_author_email', 'proposal_author_isEmailConfirmed'];
            $columnMappingExceptProposalExcludedHeaders = [
                'proposal_comments_author_email',
                'proposal_news_comments_author_email',
                'proposal_votes_author_isEmailConfirmed',
                'proposal_votes_author_isPhoneConfirmed',
                'proposal_comments_author_isEmailConfirmed',
                'proposal_comments_vote_author_isEmailConfirmed',
                'proposal_news_authors_isEmailConfirmed',
                'proposal_news_comments_author_isEmailConfirmed',
                'proposal_news_comments_vote_author_isEmailConfirmed',
                'proposal_news_comments_reportings_author_isEmailConfirmed',
                'proposal_reportings_author_isEmailConfirmed',
            ];

            foreach ($excludedHeaders as $excludedHeader) {
                unset($headers[$excludedHeader]);
            }

            foreach ($columnMappingExceptProposalExcludedHeaders as $excludedHeader) {
                unset($columnMappingExceptProposalHeader[$excludedHeader]);
            }
        }

        $this->proposalHeaderMap = $headers;

        $sample = Arr::path(array: Arr::path(array: $proposals, path: 'data.node.proposals.edges')[0], path: 'node');
        $transform = function ($item) {
            if ('section' !== $item['question']['kind']) {
                return $item['question']['title'];
            }

            return null;
        };

        $mappedValues = [];

        foreach ($sample['responses'] as $key => $item) {
            $mappedValues[$key] = $transform(item: $item);
        }

        $questions = array_filter(
            array: $mappedValues
        );

        foreach ($questions as $question) {
            $this->proposalHeaderMap[$question] = "responses.{$questionNumber}";
            ++$questionNumber;
        }

        /** @var Questionnaire $evaluationForm */
        if (
            $this->currentStep->getProposalForm()
            && ($evaluationForm = $this->currentStep->getProposalForm()->getEvaluationForm())
        ) {
            $evaluationFormAsArray = $evaluationForm
                ->getRealQuestions()
                ->filter(p: fn (AbstractQuestion $question) => AbstractQuestion::QUESTION_TYPE_SECTION !== $question->getType())
                ->toArray()
            ;

            /** @var AbstractQuestion $question */
            $questionNumber = 0;
            foreach ($evaluationFormAsArray as $question) {
                $this->proposalHeaderMap[
                    $question->getTitle()
                ] = "evaluation.responses.{$questionNumber}";
                ++$questionNumber;
            }
        }

        return array_merge($this->proposalHeaderMap, $columnMappingExceptProposalHeader);
    }

    protected function getProject(?string $projectId): ?Project
    {
        return $this->projectRepository->find(id: $projectId);
    }

    protected function getProposalVotesGraphQLQuery(
        string $proposalId,
        string $stepId,
        ?string $votesAfter = null,
        ?int $VOTES_PER_PAGE = self::VOTES_PER_PAGE
    ): string {
        $VOTE_INFOS_FRAGMENT = self::PROPOSAL_VOTE_INFOS_FRAGMENT;
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;

        if ($votesAfter) {
            $votesAfter = ', after: "' . $votesAfter . '"';
        }

        return <<<EOF
            {$VOTE_INFOS_FRAGMENT}
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {
              node(id: "{$proposalId}") {
                ... on Proposal {
                  votes(includeUnpublished: true, includeNotAccounted: true, stepId: "{$stepId}", first: {$VOTES_PER_PAGE}{$votesAfter},                     includeSecretBallot: true) {
                    totalCount
                    totalPointsCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        ... proposalVoteInfos
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getProposalReportingsGraphQLQuery(
        string $proposalId,
        ?string $reportingsAfter = null,
        ?int $REPORTING_PER_PAGE = self::REPORTINGS_PER_PAGE
    ): string {
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        $REPORTING_INFOS_FRAGMENT = self::REPORTING_INFOS_FRAGMENT;

        if ($reportingsAfter) {
            $reportingsAfter = ', after: "' . $reportingsAfter . '"';
        }

        return <<<EOF
            {$REPORTING_INFOS_FRAGMENT}
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {
              node(id: "{$proposalId}") {
                ... on Proposal {
                  reportings(first: {$REPORTING_PER_PAGE}{$reportingsAfter}) {
                    totalCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        ...reportingInfos
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getProposalCommentsGraphQLQuery(
        string $proposalId,
        ?string $commentsAfter = null,
        ?int $COMMENTS_PER_PAGE = self::COMMENTS_PER_PAGE
    ): string {
        $COMMENTS_INFO_FRAGMENT = self::COMMENT_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        $REPORTING_INFOS_FRAGMENT = self::REPORTING_INFOS_FRAGMENT;
        $USER_TYPE_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $COMMENT_VOTE_INFOS = self::COMMENT_VOTE_INFOS;

        if ($commentsAfter) {
            $commentsAfter = ', after: "' . $commentsAfter . '"';
        }

        return <<<EOF
            {$COMMENTS_INFO_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {$REPORTING_INFOS_FRAGMENT}
            {$USER_TYPE_INFOS_FRAGMENT}
            {$COMMENT_VOTE_INFOS}

            {
              node(id: "{$proposalId}") {
                ... on Proposal {
                  comments(first: {$COMMENTS_PER_PAGE}{$commentsAfter}) {
                    totalCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        ... commentInfos
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getProposalNewsGraphQLQuery(
        string $proposalId,
        ?string $newsAfter = null,
        ?string $commentsAfter = null,
        ?string $votesAfter = null,
        ?string $reportingsAfter = null,
        ?int $NEWS_PER_PAGE = self::NEWS_PER_PAGE,
        ?int $VOTES_PER_PAGE = self::VOTES_PER_PAGE,
        ?int $REPORTINGS_PER_PAGE = self::REPORTINGS_PER_PAGE,
        ?int $COMMENTS_PER_PAGE = self::COMMENTS_PER_PAGE
    ): string {
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        $VOTES_INFOS_FRAGMENT = self::COMMENT_VOTE_INFOS_FRAGMENT;
        $REPORTING_INFOS_FRAGMENT = self::REPORTING_INFOS_FRAGMENT;

        if ($newsAfter) {
            $newsAfter = ', after: "' . $newsAfter . '"';
        }

        return <<<EOF
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {$REPORTING_INFOS_FRAGMENT}
            {$VOTES_INFOS_FRAGMENT}
            {
              node(id: "{$proposalId}") {
                ... on Proposal {
                  news(first: {$NEWS_PER_PAGE}{$newsAfter}) {
                    totalCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        id
                        title
                        authors {
                          ... authorInfos
                        }
                        relatedContent {
                          __typename
                          ... on Proposal {
                            title
                          }
                          ... on Theme {
                            title
                          }
                          ... on Project {
                            title
                          }
                        }
                        comments(first: {$COMMENTS_PER_PAGE}{$commentsAfter}) {
                          pageInfo {
                            startCursor
                            endCursor
                            hasNextPage
                          }
                          edges {
                            cursor
                            node {
                              id
                              body
                              parent {
                                id
                              }
                              createdAt
                              updatedAt
                              author {
                                ... authorInfos
                              }
                              pinned
                              publicationStatus
                              votes(first: {$VOTES_PER_PAGE}{$votesAfter}) {
                                pageInfo {
                                  startCursor
                                  endCursor
                                  hasNextPage
                                }
                                edges {
                                  cursor
                                  node {
                                    ... voteInfos
                                  }
                                }
                              }
                              reportings(first: {$REPORTINGS_PER_PAGE}{$reportingsAfter}) {
                                pageInfo {
                                  startCursor
                                  endCursor
                                  hasNextPage
                                }
                                edges {
                                  cursor
                                  node {
                                    ... reportingInfos
                                  }
                                }
                              }
                            }
                          }
                        }
                        createdAt
                        updatedAt
                        commentable
                        displayedOnBlog
                        publishedAt
                        abstract
                        publicationStatus
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getProposalCommentReportingsGraphQLQuery(
        string $commentId,
        ?string $reportsAfter = null,
        ?int $REPORTINGS_PER_PAGE = self::REPORTINGS_PER_PAGE
    ): string {
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        $REPORTING_INFOS_FRAGMENT = self::REPORTING_INFOS_FRAGMENT;

        if ($reportsAfter) {
            $reportsAfter = ', after: "' . $reportsAfter . '"';
        }

        return <<<EOF
            {$REPORTING_INFOS_FRAGMENT}
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {
              node(id: "{$commentId}") {
                ... on Comment {
                  reportings(first: {$REPORTINGS_PER_PAGE}{$reportsAfter}) {
                    totalCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        ... reportingInfos
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getProposalCommentVotesGraphQLQuery(
        string $commentId,
        ?string $votesAfter = null,
        ?int $VOTES_PER_PAGE = self::VOTES_PER_PAGE
    ): string {
        $VOTE_INFOS_FRAGMENT = self::COMMENT_VOTE_INFOS;
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;

        if ($votesAfter) {
            $votesAfter = ', after: "' . $votesAfter . '"';
        }

        return <<<EOF
            {$VOTE_INFOS_FRAGMENT}
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {
              node(id: "{$commentId}") {
                ... on Comment {
                  votes(first: {$VOTES_PER_PAGE}{$votesAfter}) {
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        ... commentVoteInfos
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    protected function getContributionsGraphQLQueryByProposalStep(
        AbstractStep $proposalStep,
        bool $ownerNotAdmin = false,
        ?string $proposalAfter = null,
        ?string $votesAfter = null,
        ?string $newsAfter = null,
        ?string $reportsAfter = null,
        ?string $commentsAfter = null,
        int $PROPOSALS_PER_PAGE = self::PROPOSALS_PER_PAGE,
        int $COMMENTS_PER_PAGE = self::COMMENTS_PER_PAGE,
        int $VOTES_PER_PAGE = self::VOTES_PER_PAGE,
        int $NEWS_PER_PAGE = self::NEWS_PER_PAGE,
        int $REPORTING_PER_PAGE = self::REPORTINGS_PER_PAGE
    ): string {
        $COMMENTS_INFO_FRAGMENT = self::COMMENT_INFOS_FRAGMENT;
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = $ownerNotAdmin
            ? GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_ANONYMOUS_FRAGMENT
            : GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        $REPORTING_INFOS_FRAGMENT = self::REPORTING_INFOS_FRAGMENT;

        $VOTE_INFOS_FRAGMENT = self::PROPOSAL_VOTE_INFOS_FRAGMENT;
        $VOTES_INFOS_FRAGMENT = self::COMMENT_VOTE_INFOS_FRAGMENT;

        $COMMENT_VOTE_INFOS = self::COMMENT_VOTE_INFOS;

        if ($proposalAfter) {
            $proposalAfter = ', after: "' . $proposalAfter . '"';
        }

        if ($reportsAfter) {
            $reportsAfter = ', after: "' . $reportsAfter . '"';
        }

        return <<<EOF
            {$COMMENTS_INFO_FRAGMENT}
            {$USER_TYPE_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {$REPORTING_INFOS_FRAGMENT}
            {$VOTE_INFOS_FRAGMENT}
            {$VOTES_INFOS_FRAGMENT}
            {$COMMENT_VOTE_INFOS}
            {
              node(id: "{$proposalStep->getId()}") {
                ... on ProposalStep {
                  proposals(orderBy: {field: CREATED_AT, direction: ASC}, includeUnpublished: true, excludePendingModeration: true, first: {$PROPOSALS_PER_PAGE}{$proposalAfter}, trashedStatus: null, includeDraft: true) {
                    totalCount
                    pageInfo {
                      startCursor
                      endCursor
                      hasNextPage
                    }
                    edges {
                      cursor
                      node {
                        id
                        reference
                        id
                        title
                        allVotes: votes(stepId: "{$proposalStep->getId()}", includeUnpublished: false, first: 0) {
                            totalCount
                            totalPointsCount
                        }
                        paperVotesTotalCount(stepId: "{$proposalStep->getId()}")
                        paperVotesTotalPointsCount(stepId: "{$proposalStep->getId()}")
                        createdAt
                        publishedAt
                        updatedAt
                        publicationStatus
                        undraftAt
                        trashedAt
                        trashedReason
                        moderatedBy {
                          email
                        }
                        url
                        author {
                          ...authorInfos
                        }
                        status(step: "{$proposalStep->getId()}") {
                          name
                        }
                        estimation
                        category {
                          name
                        }
                        theme {
                          title
                        }
                        address {
                          formatted
                          lat
                          lng
                        }
                        district {
                          name (locale: FR_FR)
                        }
                        media {
                          url
                        }
                        summary
                        bodyText
                        officialResponse {
                          body
                          isPublished
                          publishedAt
                          authors {
                            ... authorInfos
                          }
                        }
                        news(first: {$NEWS_PER_PAGE}{$newsAfter}) {
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                            edges {
                              cursor
                              node {
                                id
                                title
                                authors {
                                  ... authorInfos
                                }
                                relatedContent {
                                  __typename
                                  ... on Proposal {
                                    title
                                  }
                                  ... on Theme {
                                    title
                                  }
                                  ... on Project {
                                    title
                                  }
                                }
                                comments(first: {$COMMENTS_PER_PAGE}{$commentsAfter}) {
                                  pageInfo {
                                    startCursor
                                    endCursor
                                    hasNextPage
                                  }
                                  edges {
                                    cursor
                                    node {
                                      id
                                      body
                                      parent {
                                        id
                                      }
                                      createdAt
                                      updatedAt
                                      author {
                                        ... authorInfos
                                      }
                                      pinned
                                      publicationStatus
                                      votes(first: {$VOTES_PER_PAGE}{$votesAfter}) {
                                        pageInfo {
                                          startCursor
                                          endCursor
                                          hasNextPage
                                        }
                                        edges {
                                          cursor
                                          node {
                                            ... voteInfos
                                          }
                                        }
                                      }
                                      reportings(first: {$REPORTING_PER_PAGE}{$reportsAfter}) {
                                        pageInfo {
                                          startCursor
                                          endCursor
                                          hasNextPage
                                        }
                                        edges {
                                          cursor
                                          node {
                                            ... reportingInfos
                                          }
                                        }
                                      }
                                    }
                                  }
                                }
                                createdAt
                                updatedAt
                                commentable
                                displayedOnBlog
                                publishedAt
                                abstract
                                publicationStatus
                              }
                            }
                          }
                        comments(first: {$COMMENTS_PER_PAGE}{$commentsAfter}) {
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                            edges {
                              cursor
                              node {
                                ... commentInfos
                              }
                            }
                          }
                        votes(includeUnpublished: true, includeNotAccounted: true, stepId: "{$proposalStep->getId()}", first: {$VOTES_PER_PAGE}{$votesAfter}) {
                            totalCount
                            totalPointsCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                            edges {
                              cursor
                              node {
                                ... proposalVoteInfos
                              }
                            }
                          }
                          reportings(first: {$REPORTING_PER_PAGE}) {
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                            edges {
                              cursor
                              node {
                                ...reportingInfos
                              }
                            }
                          }


                        responses {
                          ... on ValueResponse {
                            question {
                              title
                              kind
                            }
                            formattedValue
                          }
                          ... on MediaResponse {
                            question {
                              title
                              kind
                            }
                            medias {
                              url
                            }
                          }
                        }
                        evaluation {
                          responses {
                            ... on ValueResponse {
                              question {
                                id
                                title
                                kind
                              }
                              formattedValue
                            }
                            ... on MediaResponse {
                              question {
                                id
                                title
                                kind
                              }
                              medias {
                                url
                              }
                            }
                          }
                        }
                      }
                    }
                  }
                }
              }
            }
            EOF;
    }

    private function printMemoryUsage(OutputInterface $output): void
    {
        if (!$output->isVerbose()) {
            return;
        }

        $output->write(messages: "\n");
        $output->writeln(
            messages: sprintf(
                'Memory usage (currently) %dKB/ (max) %dKB',
                round(num: memory_get_usage(real_usage: true) / 1024),
                memory_get_peak_usage(real_usage: true) / 1024
            )
        );
    }
}
