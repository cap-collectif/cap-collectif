<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Helper\GraphqlQueryAndCsvHeaderHelper;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Overblog\GraphQLBundle\Request\Executor;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CreateStepContributorsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    protected static $defaultName = 'capco:export:step-contributors';
    private readonly string $projectRootDir;

    public function __construct(
        GraphQlAclListener $listener,
        private readonly ConnectionTraversor $connectionTraversor,
        ExportUtils $exportUtils,
        private readonly Executor $executor,
        private readonly LoggerInterface $logger,
        private readonly Manager $toggleManager,
        private readonly AbstractStepRepository $stepRepository,
        string $projectRootDir
    ) {
        $listener->disableAcl();
        $this->projectRootDir = $projectRootDir;
        parent::__construct($exportUtils);
    }

    /**
     * We have to make sure the string is unique for each step.
     */
    public static function getFilename(AbstractStep $step, ExportVariantsEnum $variant = ExportVariantsEnum::FULL): string
    {
        $slug = '';
        if ($step->getProject()) {
            $slug .= $step->getProject()->getSlug() . '_';
        } else {
            $slug .= $step->getId() . '_';
        }
        $slug .= $step->getSlug();

        return self::getShortenedFilename('participants_' . $slug, '.csv', false, $variant);
    }

    public function generateSheet(
        OutputInterface $output,
        AbstractStep $step,
        string $fileName,
        string $delimiter,
        bool $isVerbose
    ): void {
        $data = $this->executor
            ->execute('internal', [
                'query' => $this->getStepContributorsGraphQLQuery($step->getId()),
                'variables' => [],
            ])
            ->toArray()
        ;

        if (!isset($data['data'])) {
            $this->logger->error('GraphQL Query Error: ' . $data['error']);
            $this->logger->info('GraphQL query: ' . json_encode($data));
        }
        if (
            $isVerbose
            && isset($data['data']['node']['contributors']['totalCount'])
            && 0 === $data['data']['node']['contributors']['totalCount']
        ) {
            $output->writeln("\t<fg=magenta>Empty export: there is no contributor.</>");
        }
        $writer = WriterFactory::create(Type::CSV, $delimiter);
        if (!$writer) {
            throw new \RuntimeException('An exception occured while creating a writer.');
        }
        $writer->openToFile(sprintf('%s/public/export/%s', $this->projectRootDir, $fileName));
        $header = GraphqlQueryAndCsvHeaderHelper::USER_HEADERS;
        $isCollectOrSelectionStep = \in_array($step->getType(), ['collect', 'selection']);
        $isFranceConnectAccountCsvLine = array_search('user_isFranceConnectAssociated', $header, true);
        if (!$isCollectOrSelectionStep) {
            unset($header[$isFranceConnectAccountCsvLine]);
        }
        $writer->addRow(WriterEntityFactory::createRowFromArray($header));
        $this->connectionTraversor->traverse(
            $data,
            'contributors',
            function ($edge) use (
                $writer,
                $isCollectOrSelectionStep,
                $isFranceConnectAccountCsvLine
            ) {
                $contributor = $edge['node'];
                $row = [
                    GlobalIdResolver::getDecodedId($contributor['id'])['id'],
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
                    $contributor['phoneConfirmed'],
                    $contributor['gender'] ?? null,
                    $contributor['websiteUrl'] ?? null,
                    $contributor['biography'] ?? null,
                    $contributor['zipCode'] ?? null,
                    $contributor['city'] ?? null,
                    $contributor['firstname'],
                    $contributor['lastname'],
                    $contributor['usageFirstname'] ?? null,
                    $contributor['usageLastname'] ?? null,
                    $contributor['dateOfBirth'],
                    $contributor['postalAddress']
                        ? $contributor['postalAddress']['formatted']
                        : null,
                    ($contributor['isFranceConnectAccount'] ?? null) ? filter_var($contributor['isFranceConnectAccount'], \FILTER_VALIDATE_BOOLEAN)
                        ? 'YES'
                        : 'NO' : 'NO',
                    $contributor['phone'],
                    $contributor['url'] ?? null,
                    $contributor['userIdentificationCode'],
                ];
                if (!$isCollectOrSelectionStep) {
                    unset($row[$isFranceConnectAccountCsvLine]);
                }
                $writer->addRow(WriterEntityFactory::createRowFromArray($row));
            },
            fn ($pageInfo) => $this->getStepContributorsGraphQLQuery(
                $step->getId(),
                $pageInfo['endCursor']
            )
        );
        $writer->close();
        $this->logger->info(
            sprintf('Done generating %s/public/export/%s', $this->projectRootDir, $fileName)
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$this->toggleManager->isActive('export')) {
            $output->writeln('Please enable "export" feature to run this command');

            return 1;
        }
        $delimiter = $input->getOption('delimiter');
        $isVerbose = $input->getOption('verbose');

        $steps = $this->stepRepository->findAllExceptDebateQuestionnaire();
        foreach ($steps as $step) {
            $type = $step->getType();
            if ($isVerbose) {
                $stepSlug = $step->getSlug();
                $output->writeln("<fg=white>Examining step {$stepSlug} of type {$type}</>");
            }
            if ($step->isParticipative()) {
                $fileName = self::getFilename($step);
                $output->writeln("\t<info>Generating {$fileName} sheet as {$type}</info>");
                $this->generateSheet($output, $step, $fileName, $delimiter, $isVerbose);
                $this->executeSnapshot($input, $output, $fileName);
            }
        }

        return 0;
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setDescription('Create a csv file for each step');
    }

    private function getStepContributorsGraphQLQuery(
        string $stepId,
        ?string $userCursor = null
    ): string {
        if ($userCursor) {
            $userCursor = sprintf(', after: "%s"', $userCursor);
        }
        $CONTRIBUTOR_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::CONTRIBUTOR_FRAGMENT;
        $USER_FRAGMENT = GraphqlQueryAndCsvHeaderHelper::USER_FRAGMENT . <<<'GRAPHQL'
            usageFirstname
            usageLastname
            GRAPHQL;

        return <<<EOF
                    query {
                      node(id: "{$stepId}") {
                       ... on Consultation {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                        ... on ConsultationStep {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                        ... on CollectStep {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                        ... on SelectionStep {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                                ... on Participant {
                                    usageFirstname
                                    usageLastname
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                        ... on QuestionnaireStep {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                        ... on DebateStep {
                          contributors(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              node {
                                {$CONTRIBUTOR_FRAGMENT}
                                ...on User {
                                    {$USER_FRAGMENT}
                                }
                              }
                            }
                            totalCount
                            pageInfo {
                              startCursor
                              endCursor
                              hasNextPage
                            }
                          }
                        }
                      }
                    }
            EOF;
    }
}
