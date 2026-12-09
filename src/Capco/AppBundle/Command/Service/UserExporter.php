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
        if (!$this->shouldExport($path, $delimiter)) {
            $this->style->note('No new users to export');

            return;
        }

        $this->exportUsersByBatch($path, $delimiter);
    }

    /**
     * @param list<array<string, mixed>> $users
     */
    private function write(array $users, bool $withHeader, string $path, string $delimiter): void
    {
        $titlesByUser = $this->userRepository->findGroupTitlesForExport(array_column($users, 'id'));
        $rows = [];
        foreach ($users as $user) {
            $rows[] = $this->userNormalizer->normalize($user, $titlesByUser[$user['id']] ?? []);
        }

        $content = $this->encoder->encode($rows, CsvEncoder::FORMAT, [
            CsvEncoder::DELIMITER_KEY => $delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
        ]);

        if ($withHeader) {
            $this->fileSystem->dumpFile($path, $content);
        } else {
            $this->fileSystem->appendToFile($path, $content);
        }
    }

    private function shouldExport(string $path, string $delimiter): bool
    {
        if (!$this->userNormalizer->hasUsageNameHeaders($path, $delimiter)) {
            return true;
        }

        $oldestUpdateDate = (new \DateTime())->setTimestamp(filemtime($path));

        try {
            return $this->userRepository->hasNewUsers($oldestUpdateDate);
        } catch (\Exception $e) {
            $this->logger->error($e->getMessage());

            return false;
        }
    }

    private function exportUsersByBatch(string $path, string $delimiter): void
    {
        $locale = $this->localeProvider->provideCurrentLocale()
            ?: ($this->localeProvider->provideFallbackLocale() ?: TranslationLocale::FR_FR);

        $stagingDirectory = \dirname($path) . '/.users-export-' . bin2hex(random_bytes(8));
        $stagingPath = $stagingDirectory . '/' . basename($path);
        $this->fileSystem->mkdir($stagingDirectory, 0700);

        $cursor = null;
        $countUsers = 0;

        try {
            while ([] !== ($users = $this->userRepository->findBatchForExport(self::BATCH_SIZE, $cursor, $locale))) {
                $this->write($users, 0 === $countUsers, $stagingPath, $delimiter);
                $lastUser = $users[array_key_last($users)];
                $cursor = ['created_at' => $lastUser['created_at'], 'id' => $lastUser['id']];
                $countUsers += \count($users);
            }

            if ($countUsers > 0) {
                if (is_file($path)) {
                    $this->fileSystem->chmod($stagingPath, fileperms($path) & 0777);
                }

                $this->fileSystem->rename($stagingPath, $path, true);
            }
        } finally {
            $this->fileSystem->remove($stagingDirectory);
        }

        $this->style->writeln(sprintf('%d users has been exported', $countUsers));
    }
}
