<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\Exception\WriterNotOpenedException;
use Box\Spout\Writer\WriterInterface;
use Capco\AppBundle\Command\Utils\BooleanCell;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\AppBundle\Utils\Arr;
use Capco\AppBundle\Utils\Text;
use Overblog\GraphQLBundle\Request\Executor;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CreateCsvFromLegacyUsersCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    final public const FILENAME = 'legacyUsers.csv';

    private const VALUE_RESPONSE_TYPENAME = 'ValueResponse';
    private const MEDIA_RESPONSE_TYPENAME = 'MediaResponse';
    protected string $projectRootDir;

    /**
     * @var WriterInterface
     */
    protected $writer;

    protected array $userHeaderMap = [
        'id' => 'id',
        'email' => 'email',
        'username' => 'username',
        'createdAt' => 'createdAt',
        'updatedAt' => 'updatedAt',
        'lastLogin' => 'lastLogin',
        'rolesText' => 'rolesText',
        'enabled' => 'enabled',
        'isEmailConfirmed' => 'emailConfirmed',
        'confirmedAccountAt' => 'confirmedAccountAt',
        'locked' => 'locked',
        'phoneConfirmed' => 'phoneConfirmed',
        'phoneConfirmationSentAt' => 'phoneConfirmationSentAt',
        'userType.name' => 'userType.name',
        'consentExternalCommunication' => 'consentExternalCommunication',
        'consentInternalCommunication' => 'consentInternalCommunication',
        'gender' => 'gender',
        'firstname' => 'firstname',
        'lastname' => 'lastname',
        'usageFirstname' => ExportHeaders::USAGE_FIRSTNAME_LABEL,
        'usageLastname' => ExportHeaders::USAGE_LASTNAME_LABEL,
        'dateOfBirth' => 'dateOfBirth',
        'websiteUrl' => 'websiteUrl',
        'biography' => 'biography',
        'postalAddress.formatted' => 'postalAddress',
        'address' => 'address',
        'address2' => 'address2',
        'zipCode' => 'zipCode',
        'city' => 'city',
        'phone' => 'phone',
        'url' => 'url',
        'facebookId' => 'facebookId',
        'samlId' => 'samlId',

        'contributions.totalCount' => 'contributionsCount',
        'opinions.totalCount' => 'opinionsCount',
        'opinionVotesCount' => 'opinionVotesCount',
        'opinionVersions.totalCount' => 'opinionVersionsCount',

        'arguments.totalCount' => 'arguments.totalCount',
        'argumentVotesCount' => 'argumentVotesCount',
        'proposals.totalCount' => 'proposalsCount',
        'proposalVotesCount' => 'proposalVotesCount',
        'sources.totalCount' => 'sourcesCount',
        'replies.totalCount' => 'repliesCount',
        'deletedAccountAt' => 'deletedAccountAt',
    ];

    private ?array $customQuestions = null;

    public function __construct(
        GraphQlAclListener $listener,
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        protected ConnectionTraversor $connectionTraversor,
        protected Executor $executor,
        string $projectRootDir
    ) {
        $listener->disableAcl();
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName(name: 'capco:export:legacyUsers')->setDescription(
            description: 'Create csv file from consultation step data'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (
            !$this->toggleManager->isActive(name: Manager::export)
            || !$this->toggleManager->isActive(name: Manager::export_legacy_users)
        ) {
            $output->writeln(messages: 'Feature "export" and "export_legacy_users" must be enabled.');

            return 1;
        }

        $requestString = $this->getUsersGraphQLQuery();
        $data = $this->executor
            ->execute(schemaName: 'internal', request: [
                'query' => $requestString,
                'variables' => [],
            ])
            ->toArray()
        ;
        $this->writer = WriterFactory::create(writerType: Type::CSV, delimiter: $input->getOption(name: 'delimiter'));
        $this->writer->openToFile(
            outputFilePath: sprintf('%s/public/export/%s', $this->projectRootDir, self::FILENAME)
        );
        $this->customQuestions = $this->generateSheetHeaderQuestions();

        $header = $this->generateSheetHeader();

        $this->writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $header));

        $totalCount = Arr::path(array: $data, path: 'data.users.totalCount');
        $progress = new ProgressBar(output: $output, max: (int) $totalCount);

        $this->connectionTraversor->traverse(
            data: $data,
            path: 'users',
            callback: function ($edge) use ($progress) {
                $progress->advance();
                $user = $edge['node'];
                $this->addUserRow(user: $user);
            },
            renewalQuery: fn ($pageInfo) => $this->getUsersGraphQLQuery(userCursor: $pageInfo['endCursor'])
        );

        $this->executeSnapshot(input: $input, output: $output, id: self::FILENAME);

        $progress->finish();

        $output->writeln(messages: 'The export file "' . self::FILENAME . '" has been created.');

        return 0;
    }

    /**
     * @throws IOException
     * @throws WriterNotOpenedException
     */
    private function addUserRow(mixed $user): void
    {
        $row = [];
        foreach ($this->userHeaderMap as $path => $columnName) {
            $arr = explode(separator: '.', string: $path);
            $val = $user;
            foreach ($arr as $a) {
                if (isset($val[$a])) {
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
        $customQuestionLength = \count(value: $this->customQuestions);
        if ($customQuestionLength > 0) {
            $responses = [];

            foreach (Arr::path(array: $user, path: 'responses.edges') as $key => $edge) {
                $responses[$key] = $edge['node'];
            }
            $i = 0;
            while ($i < \count(value: $responses)) {
                $value = $this->addCustomResponse(response: $responses[$i]);
                $cleanValue = Text::cleanNewline(value: $value);

                $row[] = $this->exportUtils->parseCellValue(value: $cleanValue);
                ++$i;
            }
            while ($i < $customQuestionLength) {
                $row[] = '';
                ++$i;
            }
        }
        $this->writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $row));
    }

    private function getUsersGraphQLQuery(?string $userCursor = null): string
    {
        if ($userCursor) {
            $userCursor = sprintf(', after: "%s"', $userCursor);
        }

        return <<<EOF
            {
              users(superAdmin: false, first: 100 {$userCursor}, withDisabled: true) {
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
                    email
                    username
                    createdAt
                    updatedAt
                    lastLogin
                    rolesText
                    enabled
                    confirmedAccountAt
                    isEmailConfirmed
                    locked
                    phoneConfirmed
                    phoneConfirmationSentAt
                    userType {
                      name
                    }
                    responses {
                      edges {
                        node {
                          __typename
                          question {
                            title
                          }
                          ... on ValueResponse {
                            formattedValue
                          }
                          ... on MediaResponse {
                            medias {
                              url
                            }
                          }
                        }
                      }
                    }
                    consentExternalCommunication
                    consentInternalCommunication
                    gender
                    firstname
                    lastname
                    usageFirstname
                    usageLastname
                    dateOfBirth
                    websiteUrl
                    biography
                    postalAddress {
                      formatted
                    }
                    address
                    address2
                    zipCode
                    city
                    phone
                    url
                    facebookId
                    samlId
                    contributions {
                        totalCount
                    }
                    opinionVotesCount
                    arguments(includeTrashed: true) {
                        totalCount
                    }
                    argumentVotesCount
                    proposals {
                        totalCount
                    }
                    opinionVersions {
                        totalCount
                    }
                    proposalVotesCount
                    sources {
                        totalCount
                    }
                    replies {
                        totalCount
                    }
                    opinions {
                        totalCount
                    }
                    deletedAccountAt
                  }
                }
              }
            }
            EOF;
    }

    private function generateSheetHeaderQuestions(): array
    {
        $registrationFormQuestionsQuery = <<<'EOF'
                        {
                            registrationForm {
                                questions {
                                    title
                                }
                            }
                        }
            EOF;

        $questionsTitles = $this->executor
            ->execute(schemaName: 'internal', request: [
                'query' => $registrationFormQuestionsQuery,
                'variables' => [],
            ])
            ->toArray()
        ;

        $mappedValues = [];

        foreach ($questionsTitles['data']['registrationForm']['questions'] as $key => $edge) {
            $mappedValues[$key] = $edge['title'];
        }

        return $mappedValues;
    }

    private function generateSheetHeader(): array
    {
        return array_merge(array_values(array: $this->userHeaderMap), $this->customQuestions);
    }

    /**
     * @param array<string, mixed> $response
     */
    private function addCustomResponse(array $response): ?string
    {
        return match ($response['__typename']) {
            self::VALUE_RESPONSE_TYPENAME => $response['formattedValue'],
            self::MEDIA_RESPONSE_TYPENAME => $this->formatMediaUrls(medias: $response['medias']),
            default => throw new \LogicException(message: 'Unknown response typename'),
        };
    }

    /** @param array<array{url: string}> $medias */
    private function formatMediaUrls(array $medias): string
    {
        $urls = [];
        foreach ($medias as $key => $media) {
            $urls[$key] = $media['url'];
        }

        return implode(separator: ', ', array: $urls);
    }
}
