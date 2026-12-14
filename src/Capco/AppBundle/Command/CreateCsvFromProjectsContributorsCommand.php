<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\WriterInterface;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\Helper\GraphqlQueryAndCsvHeaderHelper;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\AppBundle\Utils\Arr;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class CreateCsvFromProjectsContributorsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    private const USER_HEADERS = [
        ExportHeaders::EXPORT_PARTICIPANT_USER_ID,
        ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL,
        ExportHeaders::EXPORT_PARTICIPANT_USERNAME,
        ExportHeaders::EXPORT_PARTICIPANT_TYPE,
        ExportHeaders::EXPORT_PARTICIPANT_USER_CREATED_AT,
        ExportHeaders::EXPORT_PARTICIPANT_USER_UPDATED_AT,
        ExportHeaders::EXPORT_PARTICIPANT_USER_LAST_LOGIN,
        ExportHeaders::EXPORT_PARTICIPANT_USER_ROLES_TEXT,
        ExportHeaders::EXPORT_PARTICIPANT_CONSENT_INTERNAL_COMMUNICATION,
        ExportHeaders::EXPORT_PARTICIPANT_USER_ENABLED,
        ExportHeaders::EXPORT_PARTICIPANT_USER_IS_EMAIL_CONFIRMED,
        ExportHeaders::EXPORT_PARTICIPANT_USER_LOCKED,
        ExportHeaders::EXPORT_PARTICIPANT_USER_IS_PHONE_CONFIRMED,
        ExportHeaders::EXPORT_PARTICIPANT_GENDER,
        ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH,
        ExportHeaders::EXPORT_PARTICIPANT_WEBSITE_URL,
        ExportHeaders::EXPORT_PARTICIPANT_BIOGRAPHY,
        ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS,
        ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE,
        ExportHeaders::EXPORT_PARTICIPANT_CITY,
        ExportHeaders::EXPORT_PARTICIPANT_PHONE,
        ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL,
        ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE,
    ];

    /**
     * @var WriterInterface
     */
    protected $writer;
    protected GraphQlAclListener $listener;
    protected string $projectRootDir;

    public function __construct(
        GraphQlAclListener $listener,
        protected ConnectionTraversor $connectionTraversor,
        ExportUtils $exportUtils,
        protected Executor $executor,
        protected Manager $toggleManager,
        string $projectRootDir,
        protected ProjectRepository $projectRepository,
        protected LoggerInterface $logger,
        private readonly TranslatorInterface $translator
    ) {
        $listener->disableAcl();
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    public static function getFilename(string $slug): string
    {
        return self::getShortenedFilename(filename: 'participants_' . $slug);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: 'capco:export:projects-contributors')->setDescription(
            description: 'Create csv file from projects contributors data'
        );
        $this->addOption(name: 'projectId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given project.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$this->toggleManager->isActive(name: 'export')) {
            return 1;
        }

        $projects = $this->getProjects(input: $input);
        foreach ($projects as $data) {
            $id = GlobalId::toGlobalId(type: 'Project', id: $data['id']);

            $project = $this->executor
                ->execute(schemaName: 'internal', request: [
                    'query' => $this->getContributorsProjectGraphQLQuery(projectId: $id),
                    'variables' => [],
                ])
                ->toArray()
            ;

            $fileName = self::getFilename(slug: $data['slug']);
            $delimiter = $input->getOption(name: 'delimiter');
            $this->writer = WriterFactory::create(writerType: Type::CSV, delimiter: $delimiter);
            $this->writer->openToFile(
                outputFilePath: sprintf('%s/public/export/%s', $this->projectRootDir, $fileName)
            );

            $this->writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $this->getTranslatedHeaders()));

            if (!isset($project['data'])) {
                $this->logger->error(message: 'GraphQL Query Error: ' . $project['error']);
                $this->logger->info(message: 'GraphQL query: ' . json_encode(value: $project));
            }

            $totalCount = Arr::path(array: $project, path: 'data.contributors.totalCount');
            $progress = new ProgressBar(output: $output, max: (int) $totalCount);

            /** @var list<array{id: string, __typename?: ?string}> $userContributors */
            $userContributors = [];

            /** @var list<array{id: string, __typename?: ?string}> $participantContributors */
            $participantContributors = [];

            $this->connectionTraversor->traverse(
                data: $project,
                path: 'contributors',
                callback: function ($edge) use (&$userContributors, &$participantContributors) {
                    if (!isset($edge['node']) || !\is_array(value: $edge['node'])) {
                        $this->logger->warning(message: 'Skipping contributor export edge with null node.', context: [
                            'edge' => $edge,
                        ]);

                        return;
                    }

                    /** @var array{id: string, __typename?: ?string} $node */
                    $node = $edge['node'];

                    if ($this->isParticipantContributor(contributor: $node)) {
                        $participantContributors[] = $node;

                        return;
                    }

                    $userContributors[] = $node;
                },
                renewalQuery: fn ($pageInfo) => $this->getContributorsProjectGraphQLQuery(projectId: $id, userCursor: $pageInfo['endCursor'])
            );

            foreach ($userContributors as $contributor) {
                $this->writeContributorRow(contributor: $contributor, progress: $progress);
            }

            foreach ($participantContributors as $contributor) {
                $this->writeContributorRow(contributor: $contributor, progress: $progress);
            }
            $this->executeSnapshot(input: $input, output: $output, id: $fileName);

            $this->writer->close();
            $output->writeln(messages: 'The export file "' . $fileName . '" has been created.');
            $progress->finish();
        }

        $output->writeln(
            messages: 1 === \count(value: $projects)
            ? 'Project contributors have been successfully exported!'
            : 'All projects contributors have been successfully exported!'
        );

        return 0;
    }

    /**
     * @param array{id: string, __typename?: ?string} $contributor
     */
    private function isParticipantContributor(array $contributor): bool
    {
        if (($contributor['__typename'] ?? null) === 'Participant') {
            return true;
        }

        return 'Participant' === GlobalId::fromGlobalId(globalId: $contributor['id'])['type'];
    }

    /**
     * @param array<string, mixed> $contributor
     */
    private function writeContributorRow(array $contributor, ProgressBar $progress): void
    {
        $row = [];

        foreach ([
            $contributor['id'],
            $contributor['email'],
            $contributor['username'] ?? null,
            ($contributor['userType'] ?? null) ? $contributor['userType']['name'] : null,
            $contributor['createdAt'],
            $contributor['updatedAt'] ?? null,
            $contributor['lastLogin'] ?? null,
            $contributor['rolesText'] ?? null,
            $contributor['consentInternalCommunication'] ?? null,
            $contributor['enabled'] ?? null,
            $contributor['isEmailConfirmed'] ?? null,
            $contributor['locked'] ?? null,
            $contributor['phoneConfirmed'] ?? null,
            $contributor['gender'] ?? null,
            $contributor['dateOfBirth'],
            $contributor['websiteUrl'] ?? null,
            $contributor['biography'] ?? null,
            $contributor['address'] ?? null,
            $contributor['zipCode'] ?? null,
            $contributor['city'] ?? null,
            $contributor['phone'],
            $contributor['url'] ?? null,
            $contributor['userIdentificationCode'],
        ] as $key => $value) {
            $row[$key] = $this->exportUtils->parseCellValue(value: $this->translateBooleanValue(value: $value));
        }

        $this->writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $row));
        $progress->advance();
    }

    /**
     * @return array<int, array{id: string, slug: string}>
     */
    private function getProjects(InputInterface $input): array
    {
        $projectId = $input->getOption(name: 'projectId');
        if (!$projectId) {
            return $this->projectRepository->findAllIdsWithSlugs();
        }

        $project = $this->projectRepository->find(id: $projectId);
        if (null === $project) {
            throw new \InvalidArgumentException(message: sprintf('Project "%s" could not be found.', $projectId));
        }

        return [[
            'id' => $project->getId(),
            'slug' => $project->getSlug(),
        ]];
    }

    private function getContributorsProjectGraphQLQuery(
        string $projectId,
        ?string $userCursor = null
    ): string {
        if ($userCursor) {
            $userCursor = sprintf(', after: "%s"', $userCursor);
        }

        $userFragment = GraphqlQueryAndCsvHeaderHelper::USER_FRAGMENT;
        $contributorFragment = GraphqlQueryAndCsvHeaderHelper::CONTRIBUTOR_FRAGMENT;

        return <<<EOF
                    query {
                        node(id: "{$projectId}") {
                            ... on Project {
                                slug
                                contributors(first: 100, orderBy: { field: CREATED_AT, direction: DESC }{$userCursor}) {
                                  totalCount
                                  pageInfo {
                                    startCursor
                                    endCursor
                                    hasNextPage
                                  }
                                  edges {
                                    cursor
                                    node {
                                      __typename
                                      {$contributorFragment}
                                      ...on User {
                                        {$userFragment}
                                      }
                                    }
                                  }
                                }
                            }
                        }
                    }
            EOF;
    }

    /**
     * @return array<int, string>
     */
    private function getTranslatedHeaders(): array
    {
        $transform = fn (string $header) => $this->translator->trans(id: $header);

        $mappedValues = [];

        foreach (self::USER_HEADERS as $key => $header) {
            $mappedValues[$key] = $transform(header: $header);
        }

        return $mappedValues;
    }

    private function translateBooleanValue(mixed $value): mixed
    {
        if (!\is_bool(value: $value)) {
            return $value;
        }

        return $this->translator->trans(id: $value ? 'global.yes' : 'global.no');
    }
}
