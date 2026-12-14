<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\AppLogNormalizer;
use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Service\FilePathResolver\AppLogFilePathResolver;
use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Exception\LocaleConfigurationException;
use Capco\AppBundle\Repository\AppLogRepository;
use Capco\AppBundle\Repository\LocaleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

class AppLogExporter
{
    final public const CSV_DELIMITER = ';';
    final public const BATCH_SIZE = 10000;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private readonly Filesystem $fileSystem,
        private readonly AppLogFilePathResolver $appLogFilePathResolver,
        private readonly AppLogNormalizer $appLogNormalizer,
        private readonly AppLogRepository $appLogRepository,
        private readonly LocaleRepository $localeRepository,
        private readonly LoggerInterface $logger
    ) {
        $this->serializer = $this->initializeSerializer();
    }

    /**
     * @throws LocaleConfigurationException
     */
    public function exportLogs(string $delimiter, SymfonyStyle $style): void
    {
        $path = $this->appLogFilePathResolver->getExportPath();

        $this->shouldExport(path: $path)
            ? $this->exportAppLogByBatch(path: $path, delimiter: $delimiter, style: $style)
            : $style->note(message: 'No new logs to export');
    }

    private function initializeSerializer(): SerializerInterface
    {
        return new Serializer(
            normalizers: [
                $this->appLogNormalizer,
            ],
            encoders: [new CsvEncoder()],
        );
    }

    /**
     * @param AppLog[] $logs
     */
    private function write(array $logs, bool $withHeader, string $path, string $delimiter): void
    {
        $context = [
            CsvEncoder::DELIMITER_KEY => $delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
            BaseNormalizer::IS_EXPORT_NORMALIZER => true,
            'is_full_export' => true,
        ];

        $content = $this->serializer->serialize(
            data: $logs,
            format: CsvEncoder::FORMAT,
            context: $context
        );

        if ($withHeader) {
            $this->fileSystem->dumpFile(filename: $path, content: $content);
        } else {
            $this->fileSystem->appendToFile(filename: $path, content: $content);
        }

        unset($content);
    }

    private function shouldExport(string $path): bool
    {
        if (!file_exists(filename: $path)) {
            return true;
        }

        $oldestCreateDate = $this->getOldestCreateDate(path: $path);

        try {
            return $this->appLogRepository->hasNewLogs(oldestCreateDate: $oldestCreateDate);
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());

            return false;
        }
    }

    private function getOldestCreateDate(string $path): \DateTime
    {
        $fileDate = filemtime(filename: $path);

        return (new \DateTime())->setTimestamp(timestamp: $fileDate);
    }

    /**
     * @throws LocaleConfigurationException
     */
    private function exportAppLogByBatch(string $path, string $delimiter, SymfonyStyle $style): void
    {
        $offset = 0;
        $countLogs = 0;
        $withHeaders = true;
        do {
            $logs = $this->appLogRepository->findAllLogsPaginated(locale: $this->localeRepository->getDefaultCode(), offset: $offset, limit: self::BATCH_SIZE);

            if ([] === $logs) {
                continue;
            }

            $this->write(logs: $logs, withHeader: $withHeaders, path: $path, delimiter: $delimiter);
            $withHeaders = false;
            $this->entityManager->clear();
            $offset += self::BATCH_SIZE;
            $countLogs += \count(value: $logs);
        } while (\count(value: $logs) > 0);

        $style->writeln(messages: sprintf('%d logs has been exported', $countLogs));
    }
}
