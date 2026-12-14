<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Capco\AppBundle\Command\Utils\BooleanCell;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\InfoResolver;
use Capco\AppBundle\Helper\GraphqlQueryAndCsvHeaderHelper;
use Capco\AppBundle\Repository\UserArchiveRepository;
use Capco\AppBundle\Utils\Arr;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Overblog\GraphQLBundle\Request\Executor;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

class CreateCsvFromUserCommand extends BaseExportCommand
{
    final public const PROPOSAL_EXPORT_PATHS = [
        'url',
        'title',
        'bodyText',
        'address_formatted',
        'createdAt',
        'updatedAt',
        'trashedAt',
        'trashedReason',
        'responses_question_title',
        'responses_formattedValue',
    ];

    final public const CONNECTIONS_EXPORT_PATHS = ['user_id', 'ipAddress', 'datetime', 'email'];
    final public const COMMENTS_EXPORT_PATHS = [
        'comment_type' => 'kind',
        'comment_id' => 'id',
        'comment_related_id' => 'related.id',
        'comment_related_type' => 'related.type',
        'comment_body' => 'body',
        'comment_createdAt' => 'createdAt',
        'comment_publishedAt' => 'publishedAt',
        'comment_updatedAt' => 'updatedAt',
        'comment_pinned' => 'pinned',
        'comment_publicationStatus' => 'publicationStatus',
    ];
    protected const COMMENTS_PER_PAGE = 150;

    protected const COMMENT_INFOS_FRAGMENT = <<<'EOF'
        fragment commentInfos on Comment {
          id
          body
          parent {
            id
          }
          related {
            id
          }
          createdAt
          publishedAt
          updatedAt
          author {
            ... authorInfos
            email
          }
          pinned
          publicationStatus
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
                email
              }
              pinned
              publicationStatus
              kind
          }
        }
        EOF;

    protected static $defaultName = 'capco:export:user';
    protected GraphQlAclListener $listener;

    public function __construct(
        protected UserRepository $userRepository,
        protected UserArchiveRepository $userArchiveRepository,
        protected EntityManagerInterface $em,
        protected Executor $executor,
        GraphQlAclListener $listener,
        ExportUtils $exportUtils,
        protected string $projectRootDir
    ) {
        $listener->disableAcl();
        $this->listener = $listener;

        parent::__construct(exportUtils: $exportUtils);
    }

    public static function getSnapshotDir(string $userId): string
    {
        return "/var/www/__snapshots__/rgpd_user_archives/{$userId}/";
    }

    public static function updateSnapshot(string $userId, string $zipPath): void
    {
        if (!file_exists(filename: $zipPath)) {
            throw new \RuntimeException(message: 'Zip path does not contain a file.');
        }

        $matchTo = self::getSnapshotDir(userId: $userId);

        // Delete current snapshot
        Process::fromShellCommandline(command: 'rm -rf ' . $matchTo)->mustRun();
        if (!mkdir(directory: $matchTo, permissions: 0755) && !is_dir(filename: $matchTo)) {
            throw new \RuntimeException(message: sprintf('Directory "%s" was not created', $matchTo));
        }
        if (
            !mkdir(directory: $concurrentDirectory = $matchTo . '/pictures', permissions: 0755)
            && !is_dir(filename: $concurrentDirectory)
        ) {
            throw new \RuntimeException(message: sprintf('Directory "%s" was not created', $concurrentDirectory));
        }

        $extractTo = '/var/www/__unziped_tmp_dir__/';
        if (!file_exists(filename: $extractTo)) {
            if (!mkdir(directory: $extractTo, permissions: 0755) && !is_dir(filename: $extractTo)) {
                throw new \RuntimeException(message: sprintf('Directory "%s" was not created', $extractTo));
            }
        }

        $zip = new \ZipArchive();
        $zip->open(filename: $zipPath);
        $zip->extractTo(pathto: $extractTo);
        $zip->close();

        $finder = new Finder();
        // Find all files in the current directory
        $finder->files()->in(dirs: $extractTo);

        foreach ($finder as $file) {
            Process::fromShellCommandline(
                command: 'mv '
                    . $extractTo
                    . $file->getRelativePathname()
                    . ' '
                    . $matchTo
                    . $file->getRelativePathname()
            )->mustRun();
            chmod(filename: $matchTo . $file->getRelativePathname(), permissions: 0755);
        }

        Process::fromShellCommandline(command: 'rm -rf ' . $extractTo)->mustRun();
    }

    public function getNodeContent($content, ?string $columnName, string $closestPath = ''): array
    {
        $keys = explode(separator: '_', string: (string) $columnName, limit: 2);
        if (\count(value: $keys) < 2) {
            $contentKey = null;
            if (isset($content[$keys[0]])) {
                $contentKey = $content[$keys[0]];
            }

            return [
                'content' => $contentKey,
                'columnName' => null,
                'isMultiple' => false,
                'closestPath' => $contentKey,
            ];
        }
        if (isset($content[$keys[0]]) || \array_key_exists(key: $keys[0], array: $content)) {
            if (!\array_key_exists(key: $keys[0], array: $content)) {
                return [
                    'content' => null,
                    'columnName' => null,
                    'isMultiple' => false,
                ];
            }

            return $this->getNodeContent(
                content: $content[$keys[0]],
                columnName: $keys[1],
                closestPath: $closestPath . '_' . $keys[0]
            );
        }

        return [
            'content' => $content,
            'columnName' => $columnName,
            'isMultiple' => true,
            'closestPath' => $closestPath,
        ];
    }

    public function getRowsForProposal(array $contents, array $header)
    {
        $columnSize = \count(value: $header);
        $rows = [];
        $rowSize = \count(value: $contents);
        $row = 0;
        foreach ($contents as $content) {
            $rows[$row] = array_fill(start_index: 0, count: $columnSize, value: null);
            for ($column = 0; $column < $columnSize; ++$column) {
                if (3 == $column) {
                }
                if ('responses_formattedValue' !== $header[$column]) {
                    $cellData = $this->getNodeContent(content: $content['node'], columnName: $header[$column]);
                    if ($cellData['isMultiple']) {
                        $ret = $this->handleMultipleResponsesForQuestions(
                            responses: $cellData['content'],
                            rowCounter: $row,
                            columnKey: $column,
                            rows: $rows,
                            size: $columnSize
                        );
                        $rows = $ret['rows'];
                        $rowSize += $ret['counter'] - $row;
                        $row = $ret['counter'];
                    } else {
                        if (\is_array(value: $cellData['content'])) {
                            $rows[$row][$column] = $cellData['content']['formatted'];
                        } else {
                            $rows[$row][$column] = $cellData['content'];
                        }
                    }
                }
            }
            if (array_filter(array: $rows[$row])) {
                ++$row;
            }
        }

        return $rows;
    }

    protected function configure(): void
    {
        parent::configure();
        $this->setDescription(description: 'Create csv file from user data')
            ->addArgument(name: 'userId', mode: InputArgument::REQUIRED, description: 'The ID of the user')
            ->addOption(
                name: 'updateSnapshot',
                shortcut: 'u',
                mode: InputOption::VALUE_NONE,
                description: '/!\ Dev only. This will re-generate snapshot artifacts for current RGPD archive.'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $userId = $input->getArgument(name: 'userId');

        /** @var User $user */
        $user = $this->userRepository->find(id: $userId);
        $encodedUserId = GlobalId::toGlobalId(type: 'User', id: $userId);
        $datas = $this->requestDatas(userId: $encodedUserId);
        $delimiter = $input->getOption(name: 'delimiter');
        $filename = $this->getZipFilenameForUser(userId: $userId);
        $zipPath = $this->projectRootDir . '/public/export/' . $filename;

        foreach ($datas as $key => $value) {
            $this->createCsv(userId: $encodedUserId, data: $value, type: $key, delimiter: $delimiter, zipPath: $zipPath);
        }
        $archive = $this->userArchiveRepository->getLastForUser(user: $user);

        if ($archive) {
            $archive->setReady(true);
            $archive->setPath($filename);
            $this->em->flush();
        }

        if (true === $input->getOption(name: 'updateSnapshot')) {
            self::updateSnapshot(userId: $userId, zipPath: $zipPath);
            $output->writeln(messages: '<info>Snapshot has been written !</info>');
        }

        $output->writeln(messages: $zipPath);

        return 0;
    }

    protected function requestDatas(string $userId): array
    {
        $datas = [];

        $types = [
            'user' => $this->getUserGraphQLQuery(userId: $userId),
            'connections' => $this->getConnectionsGraphQLQuery(userId: $userId),
            'questions' => $this->getRepliesGraphQLQuery(userId: $userId),
            'medias' => $this->getMediasGraphQLQuery(userId: $userId),
            'groups' => $this->getGroupsGraphQLQuery(userId: $userId),
            'reports' => $this->getReportsGraphQLQuery(userId: $userId),
            'events' => $this->getEventsGraphQLQuery(userId: $userId),
            'proposals' => $this->getProposalsGraphQLQuery(userId: $userId),
            'opinions' => $this->getOpinionGraphQLQuery(userId: $userId),
            'opinionsVersion' => $this->getOpinionVersionGraphQLQuery(userId: $userId),
            'arguments' => $this->getArgumentGraphQLQuery(userId: $userId),
            'sources' => $this->getSourceGraphQLQuery(userId: $userId),
            'votes' => $this->getVotesGraphQLQuery(userId: $userId),
            'comments' => $this->getCommentsGraphQLQuery(userId: $userId),
        ];

        foreach ($types as $type => $query) {
            $datas[$type] = $this->executor
                ->execute(schemaName: 'internal', request: [
                    'query' => $query,
                    'variables' => [],
                ])
                ->toArray()
            ;
        }

        return $datas;
    }

    protected function getZipFilenameForUser(string $userId): string
    {
        $hash = sha1(string: $userId . time());

        return "{$hash}.zip";
    }

    protected function createZipArchive(
        string $zipName,
        array $files,
        bool $removeFilesAfter = true,
        bool $isMedias = false
    ): void {
        $zip = new \ZipArchive();

        $zip->open(filename: $zipName, flags: \ZipArchive::CREATE);

        if ($isMedias) {
            $zip->addEmptyDir(dirname: 'pictures');
            foreach ($files as $file) {
                foreach ($file as $localName => $path) {
                    $zip->addFile(filepath: $path, entryname: '/pictures/' . $localName);
                }
            }
        } else {
            foreach ($files as $file) {
                foreach ($file as $localName => $path) {
                    $zip->addFile(filepath: $path, entryname: $localName);
                }
            }
        }

        $zip->close();

        if ($removeFilesAfter) {
            foreach ($files as $file) {
                foreach ($file as $localName => $path) {
                    unlink(filename: $path);
                }
            }
        }
    }

    protected function createCsv(
        string $userId,
        array $data,
        string $type,
        string $delimiter,
        string $zipPath
    ): void {
        $writer = WriterFactory::create(writerType: Type::CSV, delimiter: $delimiter);

        try {
            $writer->openToFile(outputFilePath: $this->getPath());
        } catch (IOException $e) {
            throw new \RuntimeException(message: 'Error while opening file: ' . $e->getMessage());
        }

        if (isset($data['errors'])) {
            throw new \RuntimeException(message: 'Failed to query GraphQL to export userId ' . $userId);
        }
        unset($data['extensions']);

        // set headers row
        $header = $this->getCleanHeadersName(data: $data, type: $type);
        $labels = $header;
        if ('user' === $type) {
            foreach ($header as $key => $field) {
                $labels[$key] = match ($field) {
                    'usualFirstName' => ExportHeaders::USAGE_FIRSTNAME_LABEL,
                    'usualLastName' => ExportHeaders::USAGE_LASTNAME_LABEL,
                    default => $field,
                };
            }
        }
        $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $labels));

        $rows = [];
        // we need to handle indepth arrays who are not mapped

        if ($contributions = Arr::path(array: $data, path: 'data.node.contributions.edges')) {
            if ('proposals' === $type) {
                $rows = $this->getRowsForProposal(contents: $contributions, header: self::PROPOSAL_EXPORT_PATHS);
            } else {
                $rows = $this->getCleanArrayForRowInsert(contents: $contributions, header: $header, isNode: true);
            }
        } elseif ($medias = Arr::path(array: $data, path: 'data.node.medias')) {
            $this->exportMedias(medias: $medias, zipPath: $zipPath);
            $rows = $this->getCleanArrayForRowInsert(contents: $medias, header: $header);
        } elseif ($comments = Arr::path(array: $data, path: 'data.node.comments.edges')) {
            $rows = $this->getCommentRows(contents: $comments);
        } elseif ($groups = Arr::path(array: $data, path: 'data.node.groups.edges')) {
            $rows = $this->getCleanArrayForRowInsert(contents: $groups, header: $header, isNode: true);
        } elseif ($connections = Arr::path(array: $data, path: 'data.node.connectionAttempt.edges')) {
            $rows = $this->getCleanArrayForRowInsert(contents: $connections, header: $header, isNode: true);
        } elseif ($reports = Arr::path(array: $data, path: 'data.node.reports.edges')) {
            $rows = $this->getCleanArrayForRowInsert(contents: $reports, header: $header, isNode: true);
        } elseif ($events = Arr::path(array: $data, path: 'data.node.events.edges')) {
            $rows = $this->getCleanArrayForRowInsert(contents: $events, header: $header, isNode: true);
        } elseif ($votes = Arr::path(array: $data, path: 'data.node.votes.edges')) {
            $rows = $this->getCleanArrayForRowInsert(contents: $votes, header: $header, isNode: true);
        } else {
            foreach ($header as $value) {
                $value = str_replace(search: '_', replace: '.', subject: (string) $value);
                $value = Arr::path(array: $data, path: "data.node.{$value}") ?? '';
                $rows[] = $value;
            }
        }

        if ('proposals' !== $type) {
            $transform = $this->exportUtils->parseCellValue(...);

            $mappedRows = [];

            foreach ($rows as $key => $value2) {
                $mappedRows[$key] = $transform(value: $value2);
            }

            $rows = $mappedRows;
        }

        if (!empty($rows) && \is_array(value: $rows[0])) {
            foreach ($rows as $k => $row) {
                $rows[$k] = WriterEntityFactory::createRowFromArray(cellValues: $row);
            }

            $writer->addRows(rows: $rows);
        } else {
            $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $rows));
        }

        $writer->close();

        if ($header) {
            $this->createZipArchive(zipName: $zipPath, files: [["{$type}.csv" => $this->getPath()]]);
        }
    }

    protected function getCommentRows(array $contents): array
    {
        $rows = [];
        foreach ($contents as $content) {
            $content = $content['node'];
            $row = [];
            foreach (self::COMMENTS_EXPORT_PATHS as $columnName => $columnKey) {
                $val = Arr::path(array: $content, path: $columnKey, default: null, delimiter: '.');
                if (\is_bool(value: $val)) {
                    $val = BooleanCell::toString(value: $val);
                }
                $row[] = $val;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    protected function getCleanArrayForRowInsert(
        array $contents,
        array $header,
        bool $isNode = false
    ): array {
        $columnSize = \count(value: $header);
        $rows = [];
        $rowCounter = 0;
        $responsesInserted = false;

        foreach ($contents as $content) {
            foreach ($header as $columnKey => $columnName) {
                if ($isNode) {
                    if (
                        str_contains(haystack: (string) $columnName, needle: 'responses_')
                        && false === $responsesInserted
                    ) {
                        $responsesDatas = $this->handleMultipleResponsesForQuestions(
                            responses: $content,
                            rowCounter: $rowCounter,
                            columnKey: $columnKey,
                            rows: $rows,
                            size: $columnSize
                        );
                        $rows = $responsesDatas['rows'];
                        $rowCounter = $responsesDatas['counter'];
                        $responsesInserted = true;
                    }
                    $cellData = Arr::path(array: $content['node'], path: $columnName, default: null, delimiter: '_');
                } else {
                    $cellData = Arr::path(array: $content, path: $columnName, default: null, delimiter: '_');
                }

                if (!\is_array(value: $cellData)) {
                    $rows[$rowCounter][] = false === $cellData ? 0 : $cellData;
                }
            }
            ++$rowCounter;
        }

        return $rows;
    }

    protected function handleMultipleResponsesForQuestions(
        array $responses,
        int $rowCounter,
        int $columnKey,
        array $rows,
        int $size
    ): array {
        $emptyRow = array_fill(start_index: 0, count: $size, value: null);

        foreach ($responses as $response) {
            if (isset($response['question']['title'])) {
                if (
                    'ValueResponse' === $response['__typename']
                    && isset($response['formattedValue'])
                ) {
                    $rows[$rowCounter][$columnKey] = $response['question']['title'];
                    $rows[$rowCounter][$columnKey + 1] = $response['formattedValue'];
                    ++$rowCounter;
                    $rows[$rowCounter] = $emptyRow;
                }

                if (
                    'MediaResponse' === $response['__typename']
                    && isset($response['medias'])
                    && !empty($response['medias'])
                ) {
                    $rows[$rowCounter][$columnKey] = $response['question']['title'];
                    if (\is_array(value: $response['medias'])) {
                        $mediaLists = '';
                        foreach ($response['medias'] as $media) {
                            if (isset($media['url'])) {
                                $mediaLists .= $media['url'] . ', ';
                            }
                        }
                        $rows[$rowCounter][$columnKey + 1] = substr(string: $mediaLists, offset: 0, length: -2);
                    } else {
                        $rows[$rowCounter][$columnKey + 1] = $response['medias'];
                    }
                    ++$rowCounter;
                    $rows[$rowCounter] = $emptyRow;
                }
            }
        }

        return ['rows' => $rows, 'counter' => $rowCounter];
    }

    protected function exportMedias(array $medias, string $zipPath)
    {
        $mediasPath = $this->projectRootDir . '/public/media/default/0001/01/';

        foreach ($medias as $media) {
            if (isset($media['providerReference'])) {
                $fileToCopy = $mediasPath . $media['providerReference'];

                $this->createZipArchive(
                    zipName: $zipPath,
                    files: [[$media['providerReference'] => $fileToCopy]],
                    removeFilesAfter: false,
                    isMedias: true
                );
            }
        }
    }

    protected function getCleanHeadersName($data, string $type): array
    {
        return match ($type) {
            'proposals' => self::PROPOSAL_EXPORT_PATHS,
            'connections' => self::CONNECTIONS_EXPORT_PATHS,
            'comments' => array_keys(array: self::COMMENTS_EXPORT_PATHS),
            default => $this->cleanGuessedHeaders(data: $data, type: $type),
        };
    }

    protected function getFilename(): string
    {
        return 'data.csv';
    }

    protected function getPath(): string
    {
        return $this->projectRootDir . '/public/export/' . $this->getFilename();
    }

    protected function getUserGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  id
                  email
                  username
                  userType {
                    name
                  }
                  createdAt
                  updatedAt
                  lastLogin
                  rolesText
                  consentExternalCommunication
                  enabled
                  locked
                  phoneConfirmed
                  phoneConfirmationSentAt
                  gender
                  firstname
                  lastname
                  usualFirstName: usageFirstname
                  usualLastName: usageLastname
                  dateOfBirth
                  websiteUrl
                  biography
                  address
                  address2
                  neighborhood
                  zipCode
                  city
                  phone
                  url
                  samlId
                  facebookId
                  facebookUrl
                  twitterUrl
                  linkedInUrl
                  opinionVotesCount
                  arguments(includeTrashed: true) {
                    totalCount
                  }
                  argumentVotesCount
                  proposals {
                    totalCount
                  }
                  proposalVotesCount
                  commentVotes {
                    totalCount
                  }
                  sources {
                    totalCount
                  }
                  opinions {
                    totalCount
                  }
                  opinionVersions {
                    totalCount
                  }
                  replies {
                    totalCount
                  }
                  projects(affiliations: [AUTHOR]) {
                    totalCount
                  }
                  comments {
                    totalCount
                  }
                  userIdentificationCode
                }
              }
            }
            EOF;
    }

    protected function getOpinionGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: OPINION, includeTrashed: true) {
                    edges {
                      node {
                        ... on Opinion {
                          title
                          bodyText
                          section {
                            title
                          }
                          createdAt
                          updatedAt
                          url
                          published
                          trashed
                          trashedAt
                          trashedReason
                          votes(first: 0) {
                            totalCount
                          }
                          arguments(first: 0) {
                            totalCount
                          }
                          sources(first: 0) {
                            totalCount
                          }
                          versions(first: 0) {
                            totalCount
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

    protected function getCommentsGraphQLQuery(
        string $userId,
        ?string $commentsAfter = null,
        ?int $COMMENTS_PER_PAGE = self::COMMENTS_PER_PAGE
    ): string {
        $COMMENTS_INFO_FRAGMENT = self::COMMENT_INFOS_FRAGMENT;
        $USER_TYPE_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_TYPE_INFOS_FRAGMENT;
        $AUTHOR_INFOS_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::AUTHOR_INFOS_FRAGMENT;
        if ($commentsAfter) {
            $commentsAfter = ', after: "' . $commentsAfter . '"';
        }

        return <<<EOF
            {$COMMENTS_INFO_FRAGMENT}
            {$AUTHOR_INFOS_FRAGMENT}
            {$USER_TYPE_FRAGMENT}

            {
              node(id: "{$userId}") {
                ... on User {
                  comments(first: {$COMMENTS_PER_PAGE}{$commentsAfter}) {
                    edges {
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

    protected function getOpinionVersionGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: OPINIONVERSION, includeTrashed: true) {
                    edges {
                      node {
                        ... on Version {
                          title
                          bodyText
                          kind
                          related {
                            url
                          }
                          comment
                          createdAt
                          updatedAt
                          url
                          published
                          trashed
                          trashedAt
                          trashedReason
                          votes(first: 0) {
                            totalCount
                          }
                          arguments(first: 0) {
                            totalCount
                          }
                          sources(first: 0) {
                            totalCount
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

    protected function getArgumentGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: ARGUMENT, includeTrashed: true) {
                    edges {
                      node {
                        ... on Argument {
                          body
                          kind
                          related {
                            url
                          }
                          type
                          createdAt
                          updatedAt
                          url
                          published
                          trashed
                          trashedAt
                          trashedReason
                          votes(first: 0) {
                            totalCount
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

    protected function getSourceGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: SOURCE, includeTrashed: true) {
                    edges {
                      node {
                        ... on Source {
                          kind
                          related {
                            url
                          }
                          url
                          body
                          createdAt
                          updatedAt
                          published
                          trashed
                          trashedAt
                          trashedReason
                          votes(first: 0) {
                            totalCount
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

    protected function getVotesGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  votes(first: 100, onlyAccounted: false) {
                    edges {
                      node {
                        kind
                        related {
                          url
                        }
                        createdAt
                        isAccounted
                        ... on PrivatableVote {
                            private
                        }
                      }
                    }
                  }
                }
              }
            }

            EOF;
    }

    protected function getRepliesGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: REPLY, includeTrashed: true) {
                    edges {
                      node {
                        ... on Reply {
                          questionnaire {
                            title
                          }
                          createdAt
                          updatedAt
                          responses {
                            __typename
                            ... on ValueResponse {
                              question {
                                title
                              }
                              formattedValue
                            }
                            ... on MediaResponse {
                              question {
                                title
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

    protected function getMediasGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  medias {
                    id
                    name
                    enabled
                    authorName
                    description
                    contentType
                    size
                    url
                    providerReference
                  }
                }
              }
            }

            EOF;
    }

    protected function getGroupsGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  groups {
                    edges {
                      node {
                        title
                        description
                        users {
                          totalCount
                        }
                        createdAt
                        updatedAt
                      }
                    }
                  }
                }
              }
            }

            EOF;
    }

    protected function getReportsGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  reports {
                    edges {
                      node {
                        kind
                        type
                        body
                        createdAt
                      }
                    }
                  }
                }
              }
            }

            EOF;
    }

    protected function getEventsGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  events(onlyWhenAuthor: true) {
                    edges {
                      node {
                        title
                        timeRange {
                          startAt
                          endAt
                        }
                        themes {
                          title
                        }
                        projects {
                          title
                        }
                        commentable
                        createdAt
                        updatedAt
                        body
                        link
                        address
                        zipCode
                        city
                        country
                      }
                    }
                  }
                }
              }
            }

            EOF;
    }

    protected function getProposalsGraphQLQuery(string $userId): string
    {
        return <<<EOF
            {
              node(id: "{$userId}") {
                ... on User {
                  contributions(type: PROPOSAL, includeTrashed: true) {
                    edges {
                      node {
                        ... on Proposal {
                          url
                          title
                          bodyText
                          address {
                            formatted
                          }
                          createdAt
                          updatedAt
                          trashedAt
                          trashedReason
                          responses {
                            __typename
                            ... on ValueResponse {
                                question {
                                    title
                                }
                                formattedValue
                            }
                            ... on MediaResponse {
                                question {
                                    title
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

    protected function getConnectionsGraphQLQuery(string $userId): string
    {
        return <<<EOF
                {
                  node(id: "{$userId}") {
                    ... on User {
                        connectionAttempt(success: true){
                          edges{
                            node{
                              user{
                                id
                              }
                              ipAddress
                              datetime
                              email
                            }
                          }
                      }
                    }
                  }
                }
            EOF;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<int|string, string>
     */
    private function cleanGuessedHeaders(array $data, string $type): array
    {
        $prefix = match ($type) {
            'medias' => 'medias_',
            'groups' => 'groups_edges_node_',
            'reports' => 'reports_edges_node_',
            'events' => 'events_edges_node_',
            'votes' => 'votes_edges_node_',
            default => 'contributions_edges_node_',
        };
        $infoResolver = new InfoResolver();
        $headers = [];
        foreach ($infoResolver->guessHeadersFromFields(data: $data) as $key => $header) {
            if ('data_node_contributions_edges_node_responses___typename' === $header) {
                continue;
            }

            $header = str_replace(search: 'data_node_', replace: '', subject: $header);
            $headers[$key] = str_replace(search: $prefix, replace: '', subject: $header);
        }

        return $headers;
    }
}
