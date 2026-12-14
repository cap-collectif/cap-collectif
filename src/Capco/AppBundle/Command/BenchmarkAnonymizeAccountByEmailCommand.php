<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\GraphQL\Mutation\AnonymizeAccountByEmailMutation;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\DBAL\Logging\DebugStack;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(
    name: 'capco:benchmark:anonymize-account-by-email',
    description: 'Run anonymizeAccountByEmail across many users and report timings/memory/query stats.',
)]
class BenchmarkAnonymizeAccountByEmailCommand extends Command
{
    public function __construct(
        private readonly AnonymizeAccountByEmailMutation $mutation,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                name: 'emails',
                mode: InputArgument::IS_ARRAY,
                description: 'Email addresses to anonymize. If omitted, the command will pick recent non-admin users (use --limit).'
            )
            ->addOption(name: 'limit', shortcut: 'l', mode: InputOption::VALUE_REQUIRED, description: 'How many users to pick when no emails are provided.', default: 10)
            ->addOption(name: 'viewer-email', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Admin email used as mutation viewer.', default: 'admin@cap-collectif.com')
            ->addOption(name: 'profile-sql', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Enable SQL profiling (query count and slowest query).')
            ->addOption(name: 'force', shortcut: 'f', mode: InputOption::VALUE_NONE, description: 'Skip confirmation prompt.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $emails = $input->getArgument(name: 'emails');
        $viewerEmail = (string) $input->getOption(name: 'viewer-email');
        $profileSql = (bool) $input->getOption(name: 'profile-sql');
        $limit = (int) $input->getOption(name: 'limit');

        $viewer = $this->userRepository->findOneByEmail(email: $viewerEmail);
        if (!$viewer instanceof User) {
            $io->error(message: sprintf('Viewer user "%s" not found.', $viewerEmail));

            return Command::FAILURE;
        }

        if (!$emails) {
            $emails = $this->pickCandidateEmails(limit: $limit);
        }

        if (!$emails) {
            $io->warning(message: 'No users found to anonymize.');

            return Command::SUCCESS;
        }

        if (!$input->getOption(name: 'force') && !$io->confirm(question: sprintf('This will anonymize %d users. Continue?', \count(value: $emails)), default: false)) {
            return Command::SUCCESS;
        }

        $stopwatch = new Stopwatch();
        $perUserStopwatch = new Stopwatch();
        $sqlLogger = null;
        $connection = $this->entityManager->getConnection();
        $previousSqlLogger = $connection->getConfiguration()->getSQLLogger();
        if ($profileSql) {
            $sqlLogger = new DebugStack();
            $connection->getConfiguration()->setSQLLogger(logger: $sqlLogger);
        }

        $io->section(message: sprintf('Starting anonymizeAccountByEmail for %d users...', \count(value: $emails)));
        $overallEvent = $stopwatch->start(name: 'anonymize_accounts');
        $rows = [];
        $peakMemory = 0;

        foreach ($emails as $email) {
            $eventName = 'anonymize_' . $email;
            $perUserStopwatch->start(name: $eventName);
            $status = 'ok';
            $message = '';

            try {
                $result = ($this->mutation)(input: new Arg(rawArguments: ['input' => ['email' => $email]]), viewer: $viewer);
                if (isset($result['errorCode'])) {
                    $status = 'error';
                    $message = (string) $result['errorCode'];
                }
            } catch (\Throwable $e) {
                $status = 'error';
                $message = $e->getMessage();
            }
            // Keep the UnitOfWork small when iterating over many users.
            $this->entityManager->clear();
            $event = $perUserStopwatch->stop(name: $eventName);
            $peakMemory = max($peakMemory, memory_get_peak_usage(real_usage: true));
            $rows[] = [
                $email,
                $event->getDuration(),
                round(num: $event->getMemory() / 1024 / 1024, precision: 2),
                $status,
                $message,
            ];
        }

        $overallEvent = $stopwatch->stop(name: 'anonymize_accounts');
        if ($profileSql) {
            $connection->getConfiguration()->setSQLLogger(logger: $previousSqlLogger);
        }

        $io->table(headers: ['Email', 'Duration (ms)', 'Memory (MB)', 'Status', 'Message'], rows: $rows);
        $io->success(message: sprintf(
            'Anonymized %d users in %d ms (peak memory %.2f MB).',
            \count(value: $emails),
            $overallEvent->getDuration(),
            $peakMemory / 1024 / 1024
        ));

        if ($profileSql && $sqlLogger instanceof DebugStack) {
            $slowest = $this->extractSlowestQuery(stack: $sqlLogger);
            $io->section(message: 'SQL profile');
            $io->writeln(messages: sprintf('Total queries: %d', \count(value: $sqlLogger->queries)));
            if ($slowest) {
                $io->writeln(messages: sprintf('Slowest query: %.2f ms', $slowest['time'] * 1000));
                $io->writeln(messages: $slowest['sql']);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function pickCandidateEmails(int $limit): array
    {
        $rows = $this->userRepository->createQueryBuilder(alias: 'u')
            ->select(select: 'u.email')
            ->where(predicates: 'u.deletedAccountAt IS NULL')
            ->andWhere('u.roles NOT LIKE :adminRole')
            ->orderBy(sort: 'u.createdAt', order: 'DESC')
            ->setParameter(key: 'adminRole', value: '%ADMIN%')
            ->setMaxResults(maxResults: $limit)
            ->getQuery()
            ->getScalarResult()
        ;

        $mappedRows = [];

        foreach ($rows as $key => $row) {
            $mappedRows[$key] = (string) $row['email'];
        }

        return $mappedRows;
    }

    /**
     * @return null|array{sql: string, time: float}
     */
    private function extractSlowestQuery(DebugStack $stack): ?array
    {
        $slowest = null;
        foreach ($stack->queries as $query) {
            $time = $query['executionMS'] ?? 0;
            if (null === $slowest || $time > $slowest['time']) {
                $slowest = ['sql' => $query['sql'], 'time' => $time];
            }
        }

        return $slowest;
    }
}
