<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\DebateArgumentInterfaceNormalizer;
use Capco\AppBundle\Command\Service\ExportInterface\ExportableDebateContributionInterface;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\DebateRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

class DebateContributionExporter extends ContributionExporter
{
    final public const BATCH_SIZE = 1000;
    private const HEADERS_TABLE_SUMMARY = [
        'Debate',
        'Debate Argument(s)',
        'Debate Anonymous Argument(s)',
    ];
    private const STYLE_TABLE_SUMMARY = 'box-double';

    public function __construct(
        protected EntityManagerInterface $entityManager,
        private readonly DebateRepository $debateRepository,
        private readonly DebateArgumentInterfaceNormalizer $debateArgumentInterfaceNormalizer,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly LoggerInterface $logger,
        Filesystem $fileSystem
    ) {
        $this->serializer = $this->initializeSerializer();
        $this->context['export_debate_contributions'] = true;

        parent::__construct(entityManager: $this->entityManager, serializer: $this->serializer, fileSystem: $fileSystem, filePathResolverContributions: $this->contributionsFilePathResolver);
    }

    public function exportDebateContributions(
        Debate $debate,
        OutputInterface $output,
        ?string $delimiter
    ): void {
        $this->setDelimiter(delimiter: $delimiter);
        $debateStep = $debate->getStep();
        $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->contributionsFilePathResolver->getSimplifiedExportPath(step: $debateStep);
        $paths[ExportVariantsEnum::FULL->value] = $this->contributionsFilePathResolver->getFullExportPath(step: $debateStep);

        if ($this->shouldExport(debate: $debate, paths: $paths)) {
            $this->exportContributionsInBatches(debate: $debate, output: $output);
        }
    }

    /**
     * @param array<string>                 $headers
     * @param array<array<int, int|string>> $valuesPerRow
     */
    public function renderTableSummaryDataPerDebate(array $headers, array $valuesPerRow, string $style, OutputInterface $output): void
    {
        (new Table(output: $output))
            ->setHeaders(headers: $headers)
            ->setRows(rows: $valuesPerRow)
            ->setStyle($style)
            ->render()
        ;
    }

    protected function getOldestUpdateDate(string $simplifiedPath, string $fullPath): \DateTime
    {
        $simplifiedFileDate = filemtime(filename: $simplifiedPath);
        $fullFileDate = filemtime(filename: $fullPath);

        return (new \DateTime())->setTimestamp(timestamp: min($simplifiedFileDate, $fullFileDate));
    }

    /**
     * @param array<string, string> $paths
     */
    private function shouldExport(Debate $debate, array $paths): bool
    {
        if (!file_exists(filename: $paths[ExportVariantsEnum::SIMPLIFIED->value]) || !file_exists(filename: $paths[ExportVariantsEnum::FULL->value])) {
            return true;
        }

        $oldestUpdateDate = $this->getOldestUpdateDate(simplifiedPath: $paths[ExportVariantsEnum::SIMPLIFIED->value], fullPath: $paths[ExportVariantsEnum::FULL->value]);

        try {
            return $this->debateRepository->hasNewArgumentsForADebate(debate: $debate, mostRecentFileModificationDate: $oldestUpdateDate);
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());

            return false;
        }
    }

    private function exportContributionsInBatches(
        Debate $debate,
        OutputInterface $output
    ): void {
        $withHeader = true;
        $argumentOffset = 0;

        $progressBar = new ProgressBar(output: $output);
        $progressBar->setFormat(format: "\n%current%/%max% %message% [%bar%] %percent%%\n");
        $progressBar->setMessage(message: 'processed argument(s) ');

        do {
            /** @var ExportableDebateContributionInterface[] $contributions */
            $contributions = $this->debateRepository->getDebateArgumentsAndDebateAnonymousArgumentsConfirmed(
                debate: $debate,
                anonymousArgumentsOffset: $argumentOffset,
                maxResults: self::BATCH_SIZE
            );

            $progressBar->setMaxSteps(max: $progressBar->getMaxSteps() + \count(value: $contributions));

            $this->exportContributions(
                opinionContributions: $contributions,
                step: $debate->getStep(),
                withHeaders: $withHeader
            );

            $valuesPerRow = $this->getValuesPerRow(debate: $debate, debateArguments: $contributions);
            $this->renderTableSummaryDataPerDebate(
                headers: self::HEADERS_TABLE_SUMMARY,
                valuesPerRow: $valuesPerRow,
                style: self::STYLE_TABLE_SUMMARY,
                output: $output
            );

            $this->entityManager->clear();
            $withHeader = false;
            $argumentOffset += self::BATCH_SIZE;
            $progressBar->advance(step: $progressBar->getMaxSteps());
        } while (self::BATCH_SIZE === \count(value: $contributions));

        $progressBar->finish();
    }

    private function initializeSerializer(): SerializerInterface
    {
        return new Serializer(
            normalizers: [
                $this->debateArgumentInterfaceNormalizer,
            ],
            encoders: [new CsvEncoder()],
        );
    }

    /**
     * @param ExportableDebateContributionInterface[] $debateArguments
     *
     * @return array<array<int, int|string>>
     */
    private function getValuesPerRow(Debate $debate, array $debateArguments): array
    {
        $debateAnonymousArguments = array_filter(
            array: $debateArguments,
            callback: fn (ExportableDebateContributionInterface $argument) => $argument instanceof DebateAnonymousArgument
        );

        $debateArguments = array_filter(
            array: $debateArguments,
            callback: fn (ExportableDebateContributionInterface $argument) => $argument instanceof DebateArgument
        );

        return [
            [
                $debate->getId(),
                \count(value: $debateArguments),
                \count(value: $debateAnonymousArguments),
            ],
        ];
    }
}
