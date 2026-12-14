<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\Service\HistoricalMediaSplit;
use Capco\AppBundle\Service\MediaDocumentReferences;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'capco:media:split-historical-private', description: 'Move historical confidential references to private copies, preserving public URLs.')]
class SplitHistoricalPrivateMediaCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly HistoricalMediaSplit $split, private readonly MediaDocumentReferences $documents)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(name: 'format', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Output format: text or json.', default: 'text')
            ->addOption(name: 'apply', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Apply changes; default is a read-only simulation.')
            ->addOption(name: 'maintenance-confirmed', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Confirm web writes, imports, workers and media purges are stopped for the entire run.')
            ->addOption(name: 'media-id', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Limit the run to one media ID.')
            ->addOption(name: 'batch-size', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Number of contents or media IDs per batch.', default: '100')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $started = hrtime(as_number: true);
        $json = 'json' === $input->getOption(name: 'format');
        $report = [
            'mode' => $input->getOption(name: 'apply') ? 'apply' : 'simulation',
            'completed' => false,
            'checked_media_count' => 0,
            'eligible_media_ids' => [],
            'converted_media_ids' => [],
            'errors' => [],
            'duration_seconds' => 0.0,
        ];
        $display = $json ? new NullOutput() : $output;

        try {
            $code = $this->runAudit(input: $input, output: $display, report: $report);
        } catch (\Throwable $error) {
            $message = $error::class . ': audit interrupted; results are incomplete.';
            $report['errors'][] = ['media_id' => null, 'message' => $message];
            (new SymfonyStyle(input: $input, output: $display))->error(message: $message);
            $code = self::FAILURE;
        }
        $report['duration_seconds'] = round(num: (hrtime(as_number: true) - $started) / 1e9, precision: 3);
        if ($json) {
            $output->writeln(messages: json_encode(value: $report, flags: \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR));
        }

        return $code;
    }

    /** @param array{mode: string, completed: bool, checked_media_count: int, eligible_media_ids: list<string>, converted_media_ids: list<string>, errors: list<array{media_id: ?string, message: string}>, duration_seconds: float} $report */
    private function runAudit(InputInterface $input, OutputInterface $output, array &$report): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        if (!\in_array(needle: $input->getOption(name: 'format'), haystack: ['text', 'json'], strict: true)) {
            $io->error(message: 'format must be text or json.');

            return self::INVALID;
        }
        $apply = (bool) $input->getOption(name: 'apply');
        if ($apply && !$input->getOption(name: 'maintenance-confirmed')) {
            $report['errors'][] = ['media_id' => null, 'message' => 'Stop all writes and media purges, then pass --maintenance-confirmed.'];
            $io->error(message: 'Stop all writes and media purges, then pass --maintenance-confirmed.');

            return self::INVALID;
        }
        $batchSize = filter_var(value: $input->getOption(name: 'batch-size'), filter: \FILTER_VALIDATE_INT, options: ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        if (false === $batchSize) {
            $report['errors'][] = ['media_id' => null, 'message' => 'batch-size must be between 1 and 1000.'];
            $io->error(message: 'batch-size must be between 1 and 1000.');

            return self::INVALID;
        }
        $connection = $this->em->getConnection();
        if ($apply && 1 !== (int) $connection->fetchOne(query: "SELECT GET_LOCK('capco-historical-media-split', 0)")) {
            $report['errors'][] = ['media_id' => null, 'message' => 'Another historical conversion is running.'];
            $io->error(message: 'Another historical conversion is running.');

            return self::FAILURE;
        }
        $filters = $this->em->getFilters();
        $filtered = $filters->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME);
        if ($filtered) {
            $filters->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
        }
        $last = '';
        $converted = $errors = 0;
        $results = [];

        try {
            $io->section(message: 'Inventory of content references');
            $progress = new ProgressBar(output: $output);
            $progress->setFormat(format: ' %current% contents [%elapsed:6s%] %message%');
            $progress->setMessage(message: 'Starting');
            $progress->minSecondsBetweenRedraws(seconds: 1);
            $progress->start();
            $inventory = $this->documents->inventory(batchSize: $batchSize, progress: static function (int $advance, string $class) use ($progress): void {
                $progress->setMessage(message: $class);
                if ($advance) {
                    $progress->advance();
                }
            }, mediaId: $input->getOption(name: 'media-id'));
            $progress->setMessage(message: 'Inventory complete');
            $progress->finish();
            $io->newLine(count: 2);
            $io->text(message: sprintf('Inventory complete: %d contents, %d referenced media.', $progress->getProgress(), \count(value: $inventory)));
            $io->section(message: 'Checking media');
            $total = $input->getOption(name: 'media-id') ? 1 : $this->em->getRepository(Media::class)->count(criteria: []);
            $io->progressStart(max: $total);
            do {
                $query = $this->em->createQueryBuilder()->select(select: 'm.id')->from(from: Media::class, alias: 'm')->where(predicates: 'm.id > :last')->setParameter(key: 'last', value: $last)->orderBy(sort: 'm.id')->setMaxResults(maxResults: $batchSize);
                if ($input->getOption(name: 'media-id')) {
                    $query->andWhere('m.id = :id')->setParameter(key: 'id', value: $input->getOption(name: 'media-id'));
                }
                $rows = $query->getQuery()->getScalarResult();
                foreach ($rows as $row) {
                    $last = $row['id'];

                    try {
                        $media = $this->em->find(className: Media::class, id: $last);
                        $references = $inventory[$last] ?? [];
                        $plan = $this->split->inspect(media: $media, references: $references);
                        if ($plan['public'] || $plan['classify']) {
                            $report['eligible_media_ids'][] = $last;
                            if ($apply) {
                                $this->split->apply(media: $media, references: $references);
                                $report['converted_media_ids'][] = $last;
                            }
                            $results[] = sprintf('%s: %d public reference(s), %d confidential reference(s), %s', $last, $plan['public'], \count(value: $plan['private']), $plan['public'] && $plan['private'] ? 'private copy required' : 'no copy required');
                            ++$converted;
                        }
                    } catch (\Throwable $error) {
                        ++$errors;
                        $message = \RuntimeException::class === $error::class ? $error->getMessage() : $error::class . ': conversion failed; original remains private.';
                        $report['errors'][] = ['media_id' => $last, 'message' => $message];
                        $io->error(message: $last . ': ' . $message);
                    } finally {
                        ++$report['checked_media_count'];
                        $this->em->clear();
                        $io->progressAdvance();
                    }
                }
            } while (\count(value: $rows) === $batchSize);
            $io->progressFinish();
        } finally {
            if ($filtered) {
                $filters->enable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }
            if ($apply) {
                $connection->executeQuery(sql: "SELECT RELEASE_LOCK('capco-historical-media-split')");
            }
        }
        $report['completed'] = true;
        $io->section(message: $apply ? 'Converted media IDs' : 'Eligible media IDs');
        if ($results) {
            $io->listing(elements: $results);
        } else {
            $io->text(message: 'None.');
        }
        $io->text(message: sprintf('%s: %d media, %d errors.', $apply ? 'Applied' : 'Simulation', $converted, $errors));

        return $errors ? self::FAILURE : self::SUCCESS;
    }
}
