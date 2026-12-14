<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\UserNormalizer;
use Capco\AppBundle\Command\Service\FilePathResolver\UsersFilePathResolver;
use Capco\AppBundle\Enum\TranslationLocale;
use Capco\AppBundle\Provider\LocaleProviderInterface;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;

class UserExporter
{
    final public const CSV_DELIMITER = ';';
    final public const BATCH_SIZE = 5000;
    private SymfonyStyle $style;
    private readonly CsvEncoder $encoder;

    public function __construct(
        private readonly Filesystem $fileSystem,
        private readonly UsersFilePathResolver $usersFilePathResolver,
        private readonly UserNormalizer $userNormalizer,
        private readonly UserRepository $userRepository,
        private readonly LocaleProviderInterface $localeProvider,
        private readonly LoggerInterface $logger,
    ) {
        $this->encoder = new CsvEncoder();
    }

    public function initializeStyle(SymfonyStyle $style): void
    {
        $this->style = $style;
    }

    public function exportUsers(string $delimiter): void
    {
        $delimiter = $delimiter ?: self::CSV_DELIMITER;
        $path = $this->usersFilePathResolver->getExportPath();
        if (!$this->shouldExport(path: $path, delimiter: $delimiter)) {
            $this->style->note(message: 'No new users to export');

            return;
        }

        $this->exportUsersByBatch(path: $path, delimiter: $delimiter);
    }

    /**
     * @param list<array<string, mixed>> $users
     */
    private function write(array $users, bool $withHeader, string $path, string $delimiter): void
    {
        $titlesByUser = $this->userRepository->findGroupTitlesForExport(userIds: array_column(array: $users, column_key: 'id'));
        $rows = [];
        foreach ($users as $user) {
            $rows[] = $this->userNormalizer->normalize(user: $user, groupTitles: $titlesByUser[$user['id']] ?? []);
        }

        $content = $this->encoder->encode(data: $rows, format: CsvEncoder::FORMAT, context: [
            CsvEncoder::DELIMITER_KEY => $delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
        ]);

        if ($withHeader) {
            $this->fileSystem->dumpFile(filename: $path, content: $content);
        } else {
            $this->fileSystem->appendToFile(filename: $path, content: $content);
        }
    }

    private function shouldExport(string $path, string $delimiter): bool
    {
        if (!$this->userNormalizer->hasUsageNameHeaders(path: $path, delimiter: $delimiter)) {
            return true;
        }

        $oldestUpdateDate = (new \DateTime())->setTimestamp(timestamp: filemtime(filename: $path));

        try {
            return $this->userRepository->hasNewUsers(since: $oldestUpdateDate);
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());

            return false;
        }
    }

    private function exportUsersByBatch(string $path, string $delimiter): void
    {
        $locale = $this->localeProvider->provideCurrentLocale()
            ?: ($this->localeProvider->provideFallbackLocale() ?: TranslationLocale::FR_FR);

        $stagingDirectory = \dirname(path: $path) . '/.users-export-' . bin2hex(string: random_bytes(length: 8));
        $stagingPath = $stagingDirectory . '/' . basename(path: $path);
        $this->fileSystem->mkdir(dirs: $stagingDirectory, mode: 0700);

        $cursor = null;
        $countUsers = 0;

        try {
            while ([] !== ($users = $this->userRepository->findBatchForExport(limit: self::BATCH_SIZE, cursor: $cursor, locale: $locale))) {
                $this->write(users: $users, withHeader: 0 === $countUsers, path: $stagingPath, delimiter: $delimiter);
                $lastUser = $users[array_key_last(array: $users)];
                $cursor = ['created_at' => $lastUser['created_at'], 'id' => $lastUser['id']];
                $countUsers += \count(value: $users);
            }

            if ($countUsers > 0) {
                if (is_file(filename: $path)) {
                    $this->fileSystem->chmod(files: $stagingPath, mode: fileperms(filename: $path) & 0777);
                }

                $this->fileSystem->rename(origin: $stagingPath, target: $path, overwrite: true);
            }
        } finally {
            $this->fileSystem->remove(files: $stagingDirectory);
        }

        $this->style->writeln(messages: sprintf('%d users has been exported', $countUsers));
    }
}
