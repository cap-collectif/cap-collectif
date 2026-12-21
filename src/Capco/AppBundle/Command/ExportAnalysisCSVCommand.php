<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\WriterInterface;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ExportAnalysisCSVCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    final public const PROPOSAL_DEFAULT_HEADER = [
        'contribution_type' => 'id',
        'proposal_id' => 'id',
        'proposal_reference' => 'reference',
        'proposal_title' => 'title',
        'proposal_createdAt' => 'createdAt',
        'proposal_publishedAt' => 'publishedAt',
        'proposal_updatedAt' => 'updatedAt',
        'proposal_publicationStatus' => 'publicationStatus',
        'proposal_trashedAt' => 'trashedAt',
        'proposal_trashedReason' => 'trashedReason',
        'proposal_moderatedBy' => 'moderatedBy.email',
        'proposal_link' => 'adminUrl',

        'proposal_author_id' => 'author.id',
        'proposal_author_username' => 'author.username',
        'proposal_author_isEmailConfirmed' => 'author.isEmailConfirmed',
        'proposal_author_email' => 'author.email',
        'proposal_author_userType_name' => 'author.userType.name',

        'proposal_status_name' => 'status.name',
        'proposal_estimation' => 'estimation',
        'proposal_category_name' => 'category.name',
        'proposal_formattedAddress' => 'address.formatted',
        'proposal_district_name' => 'district.name',
        'proposal_summary' => 'summary',
        'proposal_description' => 'bodyText',
    ];

    final public const ANALYST_DEFAULT_HEADER = [
        'proposal_analyst_id' => 'analyst.id',
        'proposal_analyst_username' => 'analyst.username',
        'proposal_analyst_email' => 'analyst.email',
        'proposal_analyst_opinion' => 'state',
        'proposal_analyst_estimated_cost' => 'estimatedCost',
    ];

    final public const DECISION_DEFAULT_HEADER = [
        'proposal_supervisor_id' => 'assessment.supervisor.id',
        'proposal_supervisor_username' => 'assessment.supervisor.username',
        'proposal_supervisor_email' => 'assessment.supervisor.email',
        'proposal_supervisor_comment' => 'assessment.body',
        'proposal_supervisor_CostEstimated' => 'assessment.estimatedCost',
        'proposal_supervisor_OfficialResponseDraft' => 'assessment.officialResponse',
        'proposal_supervisor_opinion' => 'assessment.state',

        'proposal_decision-maker_id' => 'decision.decisionMaker.id',
        'proposal_decision-maker_username' => 'decision.decisionMaker.username',
        'proposal_decision-maker_email' => 'decision.decisionMaker.email',
        'proposal_decision-maker_CostEstimated' => 'decision.estimatedCost',
        'proposal_decision-maker_OfficialResponseDraft' => 'decision.officialResponse.isPublished',
        'proposal_decision-maker_OfficialResponseDraft_Author' => 'decision.officialResponse.authors',
        'proposal_decision-maker_OfficialResponseDraft_Content' => 'decision.officialResponse.body',
        'proposal_decision-maker_decision' => 'decision.state',
        'proposal_decision-maker_decision_reason' => 'decision.refusedReason.name',
    ];

    protected const USER_INFOS_FRAGMENT = <<<'EOF'
        fragment userInfos on User {
            id
            username
            isEmailConfirmed
            email
        }
        EOF;

    protected const USER_INFOS_ANONYMOUS_FRAGMENT = <<<'EOF'
        fragment userInfos on User {
            id
            username
        }
        EOF;

    protected const PROPOSAL_ANALYSIS_FRAGMENT = <<<'EOF'

        fragment proposalInfos on Proposal {
          id
          reference
          adminUrl
          title
          createdAt
          publishedAt
          updatedAt
          publicationStatus
          trashedAt
          trashedReason
          moderatedBy {
            email
          }
          author {
            ...on User {
                ...userInfos
                userType{name}
            }
            ...on Participant {
                id
            }
          }
          status{
            name
          }
          category{name}
          address{formatted}
          district{name}
          summary
          bodyText
          estimation
          analyses {
            analyst {
              ...userInfos
            }
            state
            estimatedCost
            responses {
              id
              __typename
              ...on ValueResponse{
                formattedValue
              }
              ... on MediaResponse {
                medias {
                  id
                  url
                }
              }
              question {
                id
                title
              }
            }
          }
        }
        EOF;

    protected static $defaultName = 'capco:export:analysis';
    protected GraphQlAclListener $listener;
    protected string $projectRootDir;

    public function __construct(
        protected EntityManagerInterface $em,
        protected Executor $executor,
        GraphQlAclListener $listener,
        protected UserRepository $userRepository,
        private readonly ProjectRepository $projectRepository,
        ExportUtils $exportUtils,
        private readonly ConnectionTraversor $connectionTraversor,
        string $projectRootDir
    ) {
        parent::__construct(exportUtils: $exportUtils);
        $listener->disableAcl();
        $this->configureSnapshot();
        $this->projectRootDir = $projectRootDir;
    }

    public function generateProjectProposalsCSV(
        InputInterface $input,
        OutputInterface $output,
        array $project,
        string $delimiter,
        bool $isOnlyDecision,
        bool $isVerbose,
        bool $projectAdmin = false
    ): void {
        $firstAnalysisStep = $project['node']['firstAnalysisStep'];
        $projectSlug = $project['node']['slug'];
        $projectId = $project['node']['id'];
        if (!$firstAnalysisStep) {
            if ($isVerbose) {
                $output->writeln(messages: "<fg=red>No firstAnalysisStep for project {$projectSlug}!</>");
            }

            return;
        }

        $output->writeln(messages: '<fg=green>Generating analysis of project ' . $projectSlug . '...</>');

        $fullPath = $this->getPath(projectSlug: $projectSlug, isOnlyDecision: $isOnlyDecision, projectAdmin: $projectAdmin);

        $writer = WriterFactory::create(writerType: Type::CSV, delimiter: $delimiter);

        try {
            $writer->openToFile(outputFilePath: $fullPath);
        } catch (IOException $e) {
            throw new \RuntimeException(message: 'Error while opening file: ' . $e->getMessage());
        }

        $headers = $this->computeHeaders(isProjectAdmin: $projectAdmin);

        $dynamicQuestionHeaderPart = $this->writeHeader(
            writer: $writer,
            isOnlyDecision: $isOnlyDecision,
            firstAnalysisStepForm: $firstAnalysisStep['form'],
            headers: $headers
        );

        if (
            isset($firstAnalysisStep['proposals']['edges'])
            && 0 !== \count(value: $firstAnalysisStep['proposals']['edges'])
        ) {
            $this->connectionTraversor->traverse(
                data: $project['node'],
                path: 'firstAnalysisStep.proposals',
                callback: function ($edge) use (
                    $writer,
                    $output,
                    $dynamicQuestionHeaderPart,
                    $isOnlyDecision,
                    $isVerbose,
                    $headers
                ) {
                    $proposal = $edge['node'];
                    $this->addProposalRow(
                        writer: $writer,
                        output: $output,
                        proposal: $proposal,
                        dynamicQuestionHeaderPart: $dynamicQuestionHeaderPart,
                        isOnlyDecision: $isOnlyDecision,
                        headers: $headers,
                        isVerbose: $isVerbose
                    );
                },
                renewalQuery: function ($pageInfo) use ($isOnlyDecision, $projectId) {
                    if ($isOnlyDecision) {
                        return $this->getDecisionGraphQLQuery(projectId: $projectId, cursor: $pageInfo['endCursor']);
                    }

                    return $this->getAnalysisGraphQLQuery(projectId: $projectId, cursor: $pageInfo['endCursor']);
                }
            );
        } else {
            $output->writeln(
                messages: '<fg=red>/!\ There is no analysis in any proposal -> generating empty export.</>'
            );
        }
        $writer->close();
        if (true === $input->getOption(name: 'updateSnapshot')) {
            $this->updateSnapshot(id: self::getFilename(projectSlug: $projectSlug, isOnlyDecision: $isOnlyDecision, projectAdmin: $projectAdmin));
            $output->writeln(messages: '<info>Snapshot has been written !</info>');
        }
    }

    /**
     * We have to make sure the string is unique for each step.
     */
    public static function getFilename(
        string $projectSlug,
        bool $isOnlyDecision,
        bool $projectAdmin = false
    ): string {
        if ($isOnlyDecision) {
            return self::getShortenedFilename(
                filename: "project-{$projectSlug}-decision",
                extension: '.csv',
                projectAdmin: $projectAdmin
            );
        }

        return self::getShortenedFilename(filename: "project-{$projectSlug}-analysis", extension: '.csv', projectAdmin: $projectAdmin);
    }

    public function writeHeader(
        $writer,
        bool $isOnlyDecision,
        array $firstAnalysisStepForm,
        array $headers
    ): array {
        $proposalHeaders = $headers['proposalHeaders'];
        $analystHeaders = $headers['analystHeaders'];
        $decisionHeaders = $headers['decisionHeaders'];

        $dynamicQuestionHeaderPart = [];
        if (!$isOnlyDecision) {
            $dynamicQuestionHeaderPart = $this->getDynamicQuestionHeaderForProject(
                form: $firstAnalysisStepForm
            );
            $writer->addRow(
                WriterEntityFactory::createRowFromArray(
                    cellValues: array_keys(
                        array: array_merge($proposalHeaders, $analystHeaders, $dynamicQuestionHeaderPart)
                    )
                )
            );
        } else {
            $writer->addRow(
                WriterEntityFactory::createRowFromArray(
                    cellValues: array_keys(array: array_merge($proposalHeaders, $decisionHeaders))
                )
            );
        }

        return $dynamicQuestionHeaderPart;
    }

    /**
     * @param array<string, mixed> $proposal
     */
    public function addProposalRow(
        WriterInterface $writer,
        OutputInterface $output,
        array $proposal,
        array $dynamicQuestionHeaderPart,
        bool $isOnlyDecision,
        array $headers,
        bool $isVerbose = false
    ): void {
        $defaultRowContent = [];
        $analyses = $proposal['analyses'] ?? [];
        $assessment = $proposal['assessment'] ?? [];
        $decision = $proposal['decision'] ?? [];
        if (!$analyses && !$assessment && !$decision) {
            if ($isVerbose) {
                $output->writeln(messages: "\t<fg=red>/!\\No analysis for proposal {$proposal['title']}.</>");
            }

            $output->writeln(
                messages: "\t<info>/!\\ There is no analysis in this proposal -> generating empty export.</info>"
            );

            return;
        }
        if ($isVerbose) {
            $output->writeln(messages: "\t<info>Adding analysis of proposal {$proposal['title']}.</info>");
        }

        // We iterate over each column of a row to fill them
        foreach ($headers['proposalHeaders'] as $headerPath) {
            $cellValue = $this->getRowCellValue(proposal: $proposal, headerCell: $headerPath);
            if ('reference' === $headerPath) {
                $cellValue = '"' . $cellValue . '"';
            }
            $defaultRowContent[] = $cellValue;
        }

        if ($isOnlyDecision) {
            $this->setDecisionRows(
                writer: $writer,
                defaultRowContent: $defaultRowContent,
                proposal: $proposal,
                decisionHeaders: $headers['decisionHeaders']
            );
        } else {
            $this->setAnalysisRows(
                writer: $writer,
                defaultRowContent: $defaultRowContent,
                analyses: $proposal['analyses'],
                dynamicQuestionHeaderPart: $dynamicQuestionHeaderPart,
                analystHeaders: $headers['analystHeaders']
            );
        }
    }

    public function getRowCellValue(array $proposal, string $headerCell)
    {
        $fragmentDot = explode(separator: '.', string: $headerCell);
        if (1 === \count(value: $fragmentDot)) {
            return $proposal[$headerCell] ?? '';
        }
        $value = $proposal;
        foreach ($fragmentDot as $fragment) {
            if (!\is_array(value: $value) || !\array_key_exists(key: $fragment, array: $value)) {
                return '';
            }
            $value = $value[$fragment];
        }

        return $value ?? '';
    }

    /**
     * @param array<string, mixed> $proposal
     */
    public function getProposalQuestionAnswer(array $proposal, string $questionId): string
    {
        if (!isset($proposal['responses'])) {
            return '';
        }
        $match = array_values(
            array: array_filter(
                array: $proposal['responses'],
                callback: static fn (array $response) => isset($response['question']['id'])
                    && $response['question']['id'] === $questionId
            )
        );

        if (\count(value: $match) > 0) {
            $response = $match[0];

            switch ($response['__typename']) {
                case 'ValueResponse':
                    return $response['formattedValue'] ?? '';

                case 'MediaResponse':
                    $urls = [];

                    foreach ($response['medias'] as $key => $media) {
                        $urls[$key] = $media['url'];
                    }

                    return implode(separator: ' | ', array: $urls);
            }
        }

        return '';
    }

    public function setDecisionRows(
        WriterInterface $writer,
        array $defaultRowContent,
        array $proposal,
        array $decisionHeaders
    ): void {
        $dynamicRowContent = [];
        foreach ($decisionHeaders as $headerPath) {
            $cellValue = $this->getRowCellValue(proposal: $proposal, headerCell: $headerPath);
            $dynamicRowContent[] = \is_array(value: $cellValue)
                ? $this->formatAuthors(authors: $cellValue)
                : $cellValue;
        }

        $writer->addRow(
            row: WriterEntityFactory::createRowFromArray(
                cellValues: array_merge($defaultRowContent, $dynamicRowContent)
            )
        );
    }

    public function formatAuthors(array $authors): string
    {
        $authorUsernames = [];
        foreach ($authors as $author) {
            $authorUsernames[] = $author['username'];
        }

        return implode(separator: ', ', array: $authorUsernames);
    }

    public function setAnalysisRows(
        WriterInterface $writer,
        array $defaultRowContent,
        array $analyses,
        array $dynamicQuestionHeaderPart,
        array $analystHeaders
    ): void {
        foreach ($analyses as $analysis) {
            $dynamicRowContent = [];
            foreach ($analystHeaders as $headerPath) {
                $cellValue = $this->getRowCellValue(proposal: $analysis, headerCell: $headerPath);
                $dynamicRowContent[] = $cellValue;
            }
            foreach ($dynamicQuestionHeaderPart as $questionId) {
                $cellValue = $this->getProposalQuestionAnswer(proposal: $analysis, questionId: $questionId);
                $dynamicRowContent[] = $cellValue;
            }

            $writer->addRow(
                row: WriterEntityFactory::createRowFromArray(
                    cellValues: array_merge($defaultRowContent, $dynamicRowContent)
                )
            );
        }
    }

    protected function configure(): void
    {
        parent::configure();
        $this->addOption(
            name: 'only-decisions',
            shortcut: 'o',
            mode: InputOption::VALUE_NONE,
            description: 'Only selecting decisions'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $delimiter = $input->getOption(name: 'delimiter');
        $isVerbose = $input->getOption(name: 'verbose');
        $isOnlyDecision = $input->getOption(name: 'only-decisions');
        $projects = $this->projectRepository->findAllIdsWithSlugs();
        $output->writeln(messages: '<info>Starting generation of csv...</info>');
        foreach ($projects as $project) {
            $projectEntity = $this->projectRepository->find(id: $project['id']);
            $owner = $projectEntity->getOwner();
            $isProjectAdmin = !($owner instanceof User && $owner->isAdmin());

            $projectId = GlobalId::toGlobalId(type: 'Project', id: $project['id']);

            $data = $this->getData(isOnlyDecision: $isOnlyDecision, projectId: $projectId, cursor: null, projectAdmin: $isProjectAdmin);

            $this->generateProjectProposalsCSV(
                input: $input,
                output: $output,
                project: $data['data'],
                delimiter: $delimiter,
                isOnlyDecision: $isOnlyDecision,
                isVerbose: $isVerbose,
                projectAdmin: $isProjectAdmin
            );

            if ($isProjectAdmin) {
                $data = $this->getData(isOnlyDecision: $isOnlyDecision, projectId: $projectId);
                $this->generateProjectProposalsCSV(
                    input: $input,
                    output: $output,
                    project: $data['data'],
                    delimiter: $delimiter,
                    isOnlyDecision: $isOnlyDecision,
                    isVerbose: $isVerbose
                );
            }
        }

        $output->writeln(messages: 'Done writing.');

        return 0;
    }

    protected function getDecisionGraphQLQuery(
        string $projectId,
        ?string $cursor = null,
        bool $projectAdmin = false
    ): string {
        $AUTHOR_INFOS_FRAGMENT = $projectAdmin
            ? self::USER_INFOS_ANONYMOUS_FRAGMENT
            : self::USER_INFOS_FRAGMENT;
        $PROPOSAL_FRAGMENT = self::PROPOSAL_ANALYSIS_FRAGMENT;

        if ($cursor) {
            $cursor = ', after: "' . $cursor . '"';
        }

        return <<<EOF
            {$AUTHOR_INFOS_FRAGMENT}
            {$PROPOSAL_FRAGMENT}
            {
              node(id: "{$projectId}") {
                ...on Project {
                    id
                    slug
                    firstAnalysisStep {
                      form {
                        analysisConfiguration {
                          evaluationForm {
                            questions {
                              id
                              title
                            }
                          }
                        }
                      }
                      proposals(includeUnpublished: true{$cursor}) {
                        pageInfo {
                            hasNextPage
                            endCursor
                        }
                        edges {
                          cursor
                          node {
                            ...proposalInfos

                            assessment{
                              body
                              estimatedCost
                              officialResponse
                              state
                              body
                              supervisor{
                                ...userInfos
                              }
                            }

                            decision {
                              state
                              refusedReason{
                                name
                              }
                              estimatedCost
                              isApproved
                              officialResponse {
                                body
                                authors{
                                  username
                                }
                              }
                              decisionMaker{
                                ...userInfos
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

    protected function getAnalysisGraphQLQuery(
        string $projectId,
        ?string $cursor = null,
        bool $projectAdmin = false
    ): string {
        $AUTHOR_INFOS_FRAGMENT = $projectAdmin
            ? self::USER_INFOS_ANONYMOUS_FRAGMENT
            : self::USER_INFOS_FRAGMENT;

        $PROPOSAL_FRAGMENT = self::PROPOSAL_ANALYSIS_FRAGMENT;

        if ($cursor) {
            $cursor = ', after: "' . $cursor . '"';
        }

        return <<<EOF
            {$AUTHOR_INFOS_FRAGMENT}
            {$PROPOSAL_FRAGMENT}
            {
              node(id: "{$projectId}") {
                ...on Project {
                    id
                    slug
                    firstAnalysisStep {
                      proposals(includeUnpublished: true{$cursor}) {
                        pageInfo {
                           hasNextPage
                           endCursor
                        }
                        edges {
                          cursor
                          node {
                            ...proposalInfos
                          }
                        }
                      }
                      form {
                        analysisConfiguration {
                          evaluationForm {
                            questions {
                              id
                              title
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

    protected function getPath(
        string $projectSlug,
        bool $isOnlyDecision,
        bool $projectAdmin = false
    ): string {
        return $this->projectRootDir
            . '/public/export/'
            . self::getFilename(projectSlug: $projectSlug, isOnlyDecision: $isOnlyDecision, projectAdmin: $projectAdmin);
    }

    /**
     * @return array{proposalHeaders: non-empty-array<string, string>, analystHeaders: array{proposal_analyst_id: string, proposal_analyst_username: string, proposal_analyst_email?: string, proposal_analyst_opinion: string, proposal_analyst_estimated_cost: string}, decisionHeaders: non-empty-array<string, string>}
     */
    private function computeHeaders(bool $isProjectAdmin): array
    {
        $proposalHeaders = self::PROPOSAL_DEFAULT_HEADER;
        $analystHeaders = self::ANALYST_DEFAULT_HEADER;
        $decisionHeaders = self::DECISION_DEFAULT_HEADER;

        if ($isProjectAdmin) {
            unset(
                $proposalHeaders['proposal_author_email'],
                $proposalHeaders['proposal_author_isEmailConfirmed'],
                $analystHeaders['proposal_analyst_email'],
                $decisionHeaders['proposal_supervisor_email'],
                $decisionHeaders['proposal_decision-maker_email']
            );
        }

        return compact('proposalHeaders', 'analystHeaders', 'decisionHeaders');
    }

    private function getData(
        bool $isOnlyDecision,
        string $projectId,
        ?string $cursor = null,
        bool $projectAdmin = false
    ): array {
        if ($isOnlyDecision) {
            $data = $this->executor
                ->execute(schemaName: 'internal', request: [
                    'query' => $this->getDecisionGraphQLQuery(projectId: $projectId, cursor: $cursor, projectAdmin: $projectAdmin),
                    'variables' => [],
                ])
                ->toArray()
            ;
        } else {
            $data = $this->executor
                ->execute(schemaName: 'internal', request: [
                    'query' => $this->getAnalysisGraphQLQuery(projectId: $projectId, cursor: $cursor, projectAdmin: $projectAdmin),
                    'variables' => [],
                ])
                ->toArray()
            ;
        }

        return $data;
    }

    private function getDynamicQuestionHeaderForProject(array $form): array
    {
        $qHeader = [];
        if (isset($form['analysisConfiguration']['evaluationForm']['questions'])) {
            $questions = $form['analysisConfiguration']['evaluationForm']['questions'];
            foreach ($questions as $question) {
                $qHeader[$question['title']] = $question['id'];
            }
        }

        return $qHeader;
    }
}
