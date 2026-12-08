<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\EventListener\GraphQlAclListener;
use Capco\AppBundle\GraphQL\ConnectionTraversor;
use Capco\AppBundle\Repository\EventRepository;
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

class CreateCsvFromEventParticipantsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    final public const PUBLIC_USER_HEADERS_EVENTS = [
        'user_email',
        'user_firstname',
        'user_lastname',
        ExportHeaders::USAGE_FIRSTNAME_LABEL,
        ExportHeaders::USAGE_LASTNAME_LABEL,
        'user_privateRegistration',
    ];

    final public const USER_FRAGMENT = '
        id
        email
        username
        firstname
        lastname
        usageFirstname
        usageLastname
    ';

    protected $writer;
    protected GraphQlAclListener $listener;
    protected string $projectRootDir;

    public function __construct(
        GraphQlAclListener $listener,
        protected ConnectionTraversor $connectionTraversor,
        protected Executor $executor,
        string $projectRootDir,
        protected LoggerInterface $logger,
        protected EventRepository $eventRepository,
        ExportUtils $exportUtils,
        protected Manager $manager
    ) {
        $listener->disableAcl();
        $this->projectRootDir = $projectRootDir;

        parent::__construct($exportUtils);
    }

    /**
     * We have to make sure the string is unique for each step.
     */
    public static function getFilename(string $eventSlug): string
    {
        return self::getShortenedFilename('participants-' . $eventSlug);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this->setName('capco:export:events:participants')->setDescription(
            'Create csv file from events participants'
        );
        $this->addOption(name: 'eventId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given event.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        if (!$this->manager->isActive('export')) {
            $output->writeln('Please enable "export" feature to run this command');

            return 1;
        }

        $eventId = $input->getOption('eventId');
        $events = $this->eventRepository->findAllWithRegistration($eventId);
        if (null !== $eventId && [] === $events) {
            $output->writeln('<error>No eligible event found for the requested ID.</error>');

            return 1;
        }
        foreach ($events as $event) {
            $fileName = self::getFilename($event['slug']);
            $this->generateEventParticipantsFile($event, $input, $output, $fileName);
            $this->executeSnapshot($input, $output, $fileName);

            $this->printMemoryUsage($output);
        }

        return 0;
    }

    private function printMemoryUsage(OutputInterface $output): void
    {
        if (!$output->isVerbose()) {
            return;
        }

        $output->write("\n");
        $output->writeln(
            sprintf(
                'Memory usage (currently) %dKB/ (max) %dKB',
                round(memory_get_usage(true) / 1024),
                memory_get_peak_usage(true) / 1024
            )
        );
    }

    private function generateEventParticipantsFile(
        array $event,
        InputInterface $input,
        OutputInterface $output,
        string $fileName
    ): void {
        $data = $this->executor
            ->execute('internal', [
                'query' => $this->getEventParticipantsGraphQLQuery($event['id']),
                'variables' => [],
            ])
            ->toArray()
        ;

        if (!isset($data['data'])) {
            $this->logger->error('GraphQL Query Error: ' . $data['errors']);
            $this->logger->info('GraphQL query: ' . json_encode($data));
        }
        $this->writer = WriterFactory::create(Type::CSV, $input->getOption('delimiter'));
        $this->writer->openToFile(sprintf('%s/public/export/%s', $this->projectRootDir, $fileName));
        $this->writer->addRow(
            WriterEntityFactory::createRowFromArray(self::PUBLIC_USER_HEADERS_EVENTS)
        );
        $writer = $this->writer;

        $totalCount = Arr::path($data, 'data.events.totalCount');
        $progress = new ProgressBar($output, (int) $totalCount);

        $this->connectionTraversor->traverse(
            $data,
            'participants',
            function ($edge) use ($writer, $progress) {
                $contributor = $edge['node'];
                if (isset($contributor['id'])) {
                    $writer->addRow(
                        WriterEntityFactory::createRowFromArray([
                            $contributor['email'],
                            $contributor['firstname'],
                            $contributor['lastname'],
                            $contributor['usageFirstname'],
                            $contributor['usageLastname'],
                            $edge['registeredAnonymously'] ? 'yes' : 'no',
                        ])
                    );
                } else {
                    $writer->addRow(
                        WriterEntityFactory::createRowFromArray([
                            $contributor['notRegisteredEmail'],
                            $contributor['username'],
                            null,
                            null,
                            null,
                            $edge['registeredAnonymously'] ? 'yes' : 'no',
                        ])
                    );
                }
                $progress->advance();
            },
            fn ($pageInfo) => $this->getEventParticipantsGraphQLQuery(
                $event['id'],
                $pageInfo['endCursor']
            )
        );

        $writer->close();
        $progress->finish();
        $output->writeln('The export file "<info>' . $fileName . '</info>" has been created.');
    }

    private function getEventParticipantsGraphQLQuery(
        string $eventId,
        ?string $userCursor = null
    ): string {
        if ($userCursor) {
            $userCursor = sprintf(', after: "%s"', $userCursor);
        }

        $eventId = GlobalId::toGlobalId('Event', $eventId);
        $USER_FRAGMENT = self::USER_FRAGMENT;

        return <<<EOF
                    query {
                      node(id: "{$eventId}") {
                        ... on Event {
                          participants(first: 50 {$userCursor}) {
                            edges {
                              cursor
                              registeredAt
                              registeredAnonymously
                              node {
                                ... on User {
                                    {$USER_FRAGMENT}
                                }
                                ... on NotRegistered {
                                  username
                                  notRegisteredEmail: email
                                }
                              }
                            }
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
