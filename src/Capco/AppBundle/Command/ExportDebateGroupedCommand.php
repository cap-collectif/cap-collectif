<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Repository\DebateRepository;
use Capco\AppBundle\Repository\DebateStepRepository;
use Capco\AppBundle\Repository\DebateVoteRepository;
use Capco\AppBundle\Service\CsvDataFormatter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportDebateGroupedCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    private const BATCH_SIZE = 500;

    private const HEADER_KEYS = [
        ExportHeaders::EXPORT_PARTICIPANT_USER_ID,
        ExportHeaders::EXPORT_PARTICIPANT_USERNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_INTERNAL_COMMUNICATION,
        ExportHeaders::EXPORT_CONTRIBUTION_NO_ACCOUNT_EMAIL,
        ExportHeaders::EXPORT_PARTICIPANT_PHONE,
        ExportHeaders::EXPORT_PARTICIPANT_TYPE,
        ExportHeaders::EXPORT_PARTICIPANT_FIRSTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_LASTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH,
        ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS,
        ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE,
        ExportHeaders::EXPORT_PARTICIPANT_CITY,
        ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL,
        ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE,
        ExportHeaders::EXPORT_VOTE_PUBLISHED_AT,
        ExportHeaders::EXPORT_VOTE_TYPE,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_PUBLISHED_AT,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_ACCOUNT,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_CONTENT,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_TYPE,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_VOTE_NUMBER,
    ];

    protected static $defaultName = 'capco:export:debate-grouped';

    // @phpstan-ignore-next-line
    private readonly string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        string $projectRootDir,
        private readonly Stopwatch $stopwatch,
        private readonly EntityManagerInterface $em,
        private readonly TranslatorInterface $translator,
        private readonly ContributorNameResolver $contributorNameResolver,
        private readonly DebateRepository $debateRepository,
        private readonly DebateStepRepository $debateStepRepository,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly UserUrlResolver $userUrlResolver,
        private readonly DebateVoteRepository $debateVoteRepository,
        private readonly CsvDataFormatter $csvDataFormatter,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct(exportUtils: $exportUtils);
        $this->projectRootDir = $projectRootDir;
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setDescription(
                description: 'Export Votes debate contributions, contains only contributions from users validated accounts.'
            )
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only export the given debate step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return Command::FAILURE;
        }

        $this->stopwatch->start(name: 'export_debate_grouped', category: 'Memory usage - Execution time');

        $debates = null;
        if ($input->getOption(name: 'stepId')) {
            $debateStep = $this->debateStepRepository->find(id: $input->getOption(name: 'stepId'));
            $debate = $debateStep ? $debateStep->getDebate() : null;
            $debates = $debate ? [$debate] : [];
        }

        $debateCount = $debates ? \count(value: $debates) : $this->debateRepository->count(criteria: []);

        if (0 === $debateCount) {
            $style->error(message: 'No debate found');

            return Command::SUCCESS;
        }

        $style->writeln(messages: sprintf('Found %d debate(s)', $debateCount));
        $style->note(message: 'Starting the export.');

        $tableSummary = (new Table(output: $output))
            ->setHeaderTitle(title: 'Export contributions')
            ->setStyle(name: 'box-double')
            ->setHeaders(headers: ['Debate', 'Debate(s) exported'])
        ;

        $transform = fn (string $header) => $this->translator->trans(id: $header);

        $translatedHeaderKeys = [];

        foreach (self::HEADER_KEYS as $key => $header) {
            $translatedHeaderKeys[$key] = $transform(header: $header);
        }
        $delimiterOption = $input->getOption(name: 'delimiter');
        $delimiter = \is_string(value: $delimiterOption) && '' !== $delimiterOption
            ? $delimiterOption
            : self::DEFAULT_CSV_DELIMITER;

        $totalArguments = 0;

        $debates ??= $this->debateRepository->findAll();

        foreach ($debates as $debate) {
            $step = $debate->getStep();

            $path = $this->contributionsFilePathResolver->getGroupedExportPath(step: $step);
            $this->ensureExportDirectory(filePath: $path);

            $handle = fopen(filename: $path, mode: 'w');
            if (!$handle) {
                return Command::FAILURE;
            }

            $this->writeUtf8Bom(handle: $handle);
            fputcsv(stream: $handle, fields: $translatedHeaderKeys, separator: $delimiter);

            $arguments = $this->debateRepository->getDebateArgumentsConfirmedToIterable(debate: $debate);
            $anonymousArguments = $this->debateRepository->getDebateAnonymousArgumentsConfirmedToIterable(debate: $debate);

            $loopArgumentsCount = $this->debateRepository->getDebateArgumentsConfirmedCount(debate: $debate);
            $loopAnonymousArgumentsCount = $this->debateRepository->getDebateAnonymousArgumentsConfirmedCount(debate: $debate);

            $loopTotal = $loopArgumentsCount + $loopAnonymousArgumentsCount;

            if (0 === $loopTotal) {
                continue;
            }

            $progressBar = $style->createProgressBar(max: $loopTotal);
            $progressBar->setFormat(
                format: "\n%current%/%max% processed argument(s)  [%bar%] %percent%%"
                . "\n\nTotal Arguments Processed: %total_processed%"
                . "\nMemory Used: %memory_used%\n"
            );
            $progressBar->setMessage(message: 'processed argument(s) ');
            $progressBar->setOverwrite(overwrite: false);

            try {
                $argumentsCount = $this->insertArgumentsIntoCsv(arguments: $arguments, handle: $handle, style: $style, delimiter: $delimiter);
                $anonymousArgumentsCount = $this->insertAnonymousArgumentsIntoCsv(anonymousArguments: $anonymousArguments, handle: $handle, style: $style, delimiter: $delimiter);
            } catch (\Exception $e) {
                $this->logger->error(message: sprintf('An error occured during generation of csv file %s : %s', $path, $e->getMessage()));

                fclose(stream: $handle);
                unlink(filename: $path);

                continue;
            }

            $totalArguments += $argumentsCount;
            $totalArguments += $anonymousArgumentsCount;

            $memUse = round(num: memory_get_usage() / 1000000, precision: 2) . 'MB';
            $style->writeln(messages: sprintf('Total arguments Processed: %d (memory used: %s)', $totalArguments, $memUse));

            $progressBar->setMessage(message: $memUse, name: 'memory_used');
            $progressBar->setMessage(message: (string) $argumentsCount, name: 'total_processed');
            $progressBar->advance();
            $style->newLine(count: 2);

            fclose(stream: $handle);

            $tableSummary->addRows(rows: [[$step->getTitle(), $loopTotal], new TableSeparator()]);
            $style->writeln(messages: "\n<info>Exported the CSV files grouped: {$path}</info>\n");

            if (file_exists(filename: $path)) {
                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: $step->getType() . '/' . $this->contributionsFilePathResolver->getFileName(step: $step, variant: ExportVariantsEnum::GROUPED)
                );
            }
        }

        $tableSummary->setFooterTitle(title: 'Total Proposals: ' . $totalArguments);
        $tableSummary->render();

        $eventInfo = $this->stopwatch->stop(name: 'export_debate_grouped')->__toString();
        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::$defaultName,
            $eventInfo
        ));

        return Command::SUCCESS;
    }

    /**
     * @param iterable<DebateArgument> $arguments
     * @param resource                 $handle
     */
    private function insertArgumentsIntoCsv(
        iterable $arguments,
        mixed $handle,
        SymfonyStyle $style,
        string $delimiter
    ): int {
        $style->newLine(count: 2);

        $argumentsCount = 0;

        foreach ($arguments as $argument) {
            /** @var User $author */
            $author = $argument->getAuthor();

            $vote = $this->debateVoteRepository->getDebateVoteByUser(user: $author, debate: $argument->getDebate());

            $csvData = [
                ExportHeaders::EXPORT_PARTICIPANT_USER_ID => $author->getId(),
                ExportHeaders::EXPORT_PARTICIPANT_USERNAME => $this->contributorNameResolver->resolveUsername(contributor: $author),
                ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL => $author->getEmail(),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_INTERNAL_COMMUNICATION => $this->csvDataFormatter->getReadableBoolean(value: $author->isConsentExternalCommunication()),
                ExportHeaders::EXPORT_CONTRIBUTION_NO_ACCOUNT_EMAIL => $this->csvDataFormatter->getReadableBoolean(value: false),
                ExportHeaders::EXPORT_PARTICIPANT_PHONE => $author->getPhone(),
                ExportHeaders::EXPORT_PARTICIPANT_TYPE => $author->getUserType()?->getName(),
                ExportHeaders::EXPORT_PARTICIPANT_FIRSTNAME => $author->getFirstName(),
                ExportHeaders::EXPORT_PARTICIPANT_LASTNAME => $author->getLastName(),
                ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME => $author->getUsageFirstname(),
                ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME => $author->getUsageLastname(),
                ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH => $this->csvDataFormatter->getNullableDatetime(dateTime: $author->getDateOfBirth()),
                ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS => $author->getPostalAddress()?->getFormatted(),
                ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE => $author->getZipCode(),
                ExportHeaders::EXPORT_PARTICIPANT_CITY => $author->getCity(),
                ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL => $this->userUrlResolver->__invoke(user: $author),
                ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE => $author->getUserIdentificationCode()?->getIdentificationCode(),
                ExportHeaders::EXPORT_VOTE_PUBLISHED_AT => null !== $vote ? $this->csvDataFormatter->getNullableDatetime(dateTime: $vote->getPublishedAt()) : null,
                ExportHeaders::EXPORT_VOTE_TYPE => null !== $vote ? $this->getTranslatedVoteType(voteType: $vote->getType()) : null,
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_PUBLISHED_AT => $this->csvDataFormatter->getNullableDatetime(dateTime: $argument->getPublishedAt()),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_ACCOUNT => $this->csvDataFormatter->getReadableBoolean(value: true),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_CONTENT => $argument->getBodyText(),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_TYPE => null !== $vote ? $this->translator->trans(id: ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_TYPES[$vote->getType()]) : null,
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_VOTE_NUMBER => $argument->getVotes()->count(),
            ];

            $hasBeenInserted = fputcsv(stream: $handle, fields: array_values(array: $csvData), separator: $delimiter);

            if (!$hasBeenInserted) {
                throw new \RuntimeException(message: sprintf('An error occured while writing argument in the file : %s', json_encode(value: $csvData)));
            }

            if (($argumentsCount % self::BATCH_SIZE) === 0) {
                $this->em->clear();
            }

            ++$argumentsCount;
        }

        return $argumentsCount;
    }

    /**
     * @param iterable<DebateAnonymousArgument> $anonymousArguments
     * @param resource                          $handle
     */
    private function insertAnonymousArgumentsIntoCsv(
        iterable $anonymousArguments,
        mixed $handle,
        SymfonyStyle $style,
        string $delimiter
    ): int {
        $style->newLine(count: 2);

        $anonymousArgumentsCount = 0;

        foreach ($anonymousArguments as $anonymousArgument) {
            $csvData = [
                ExportHeaders::EXPORT_PARTICIPANT_USER_ID => null,
                ExportHeaders::EXPORT_PARTICIPANT_USERNAME => $this->contributorNameResolver->resolveUsername(contributor: $anonymousArgument),
                ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL => $anonymousArgument->getEmail(),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_INTERNAL_COMMUNICATION => $this->csvDataFormatter->getReadableBoolean(value: $anonymousArgument->isConsentInternalCommunication()),
                ExportHeaders::EXPORT_CONTRIBUTION_NO_ACCOUNT_EMAIL => $this->csvDataFormatter->getReadableBoolean(value: true),
                ExportHeaders::EXPORT_PARTICIPANT_PHONE => null,
                ExportHeaders::EXPORT_PARTICIPANT_TYPE => null,
                ExportHeaders::EXPORT_PARTICIPANT_FIRSTNAME => null,
                ExportHeaders::EXPORT_PARTICIPANT_LASTNAME => null,
                ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME => null,
                ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME => null,
                ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH => null,
                ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS => null,
                ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE => null,
                ExportHeaders::EXPORT_PARTICIPANT_CITY => null,
                ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL => null,
                ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE => null,
                // Anonymous arguments do not keep a stable relation to the anonymous vote entity.
                // We export the vote data from the argument itself because the anonymous flow
                // publishes an argument only after the participant has selected a vote type.
                ExportHeaders::EXPORT_VOTE_PUBLISHED_AT => $this->csvDataFormatter->getNullableDatetime(dateTime: $anonymousArgument->getPublishedAt()),
                ExportHeaders::EXPORT_VOTE_TYPE => $this->getTranslatedVoteType(voteType: $anonymousArgument->getType()),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_PUBLISHED_AT => $this->csvDataFormatter->getNullableDatetime(dateTime: $anonymousArgument->getPublishedAt()),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_AUTHOR_ACCOUNT => $this->csvDataFormatter->getReadableBoolean(value: false),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_CONTENT => $anonymousArgument->getBodyText(),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_TYPE => $this->translator->trans(id: ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_TYPES[$anonymousArgument->getType()]),
                ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENT_VOTE_NUMBER => $anonymousArgument->getVotes()->count(),
            ];

            $hasBeenInserted = fputcsv(stream: $handle, fields: array_values(array: $csvData), separator: $delimiter);

            if (!$hasBeenInserted) {
                throw new \RuntimeException(message: sprintf('An error occured while writing argument in the file : %s', json_encode(value: $csvData)));
            }

            if (($anonymousArgumentsCount % self::BATCH_SIZE) === 0) {
                $this->em->clear();
            }

            ++$anonymousArgumentsCount;
        }

        return $anonymousArgumentsCount;
    }

    /**
     * Excel auto-detects UTF-8 when BOM is present.
     *
     * @param resource $handle
     */
    private function writeUtf8Bom($handle): void
    {
        fwrite(stream: $handle, data: "\xEF\xBB\xBF");
    }

    private function getTranslatedVoteType(string $voteType): ?string
    {
        return isset(ExportHeaders::EXPORT_VOTE_TYPES[$voteType])
            ? $this->translator->trans(id: ExportHeaders::EXPORT_VOTE_TYPES[$voteType])
            : null;
    }
}
