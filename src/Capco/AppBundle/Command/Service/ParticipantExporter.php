<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Service\ExportInterface\ExportableContributionInterface;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\SerializerInterface;

class ParticipantExporter
{
    public const CSV_DELIMITER = ';';
    protected bool $hasParticipants = false;
    protected SymfonyStyle $style;
    protected string $delimiter = self::CSV_DELIMITER;
    protected ?AbstractStep $step = null;

    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected SerializerInterface $serializer,
        protected readonly Filesystem $fileSystem
    ) {}

    public function initializeStyle(SymfonyStyle $style): void
    {
        $this->style = $style;
    }

    public function setStep(AbstractStep $step): void
    {
        $this->step = $step;
    }

    /**
     * @param array<string, string> $paths
     */
    protected function getOldestUpdateDate(array $paths): \DateTime
    {
        $simplifiedFileDate = filemtime(filename: $paths[ExportVariantsEnum::SIMPLIFIED->value]);
        $fullFileDate = filemtime(filename: $paths[ExportVariantsEnum::FULL->value]);

        return (new \DateTime())->setTimestamp(timestamp: min($simplifiedFileDate, $fullFileDate));
    }

    /**
     * @param array<ExportableContributionInterface|Participant|Reply|User> $participants
     * @param array<string, string>                                         $paths
     */
    protected function exportParticipants(array $participants, array $paths, bool $withHeaders, bool $append = false): void
    {
        if (!$participants) {
            return;
        }
        $this->hasParticipants = true;
        $this->writeFiles(participants: $participants, paths: $paths, withHeaders: $withHeaders);
    }

    /**
     * @param array<ExportableContributionInterface|Participant|Reply|User> $participants
     * @param array<string, string>                                         $paths
     */
    protected function writeFiles(array $participants, array $paths, bool $withHeaders, bool $append = false): void
    {
        $this->write(path: $paths[ExportVariantsEnum::SIMPLIFIED->value], data: $participants, withHeader: $withHeaders, variant: ExportVariantsEnum::SIMPLIFIED, append: $append);
        $this->write(path: $paths[ExportVariantsEnum::FULL->value], data: $participants, withHeader: $withHeaders, variant: ExportVariantsEnum::FULL, append: $append);
    }

    protected function setDelimiter(?string $delimiter): void
    {
        if ($delimiter) {
            $this->delimiter = $delimiter;
        }
    }

    protected function write(string $path, array $data, bool $withHeader, ExportVariantsEnum $variant, bool $append): void
    {
        $context = [
            CsvEncoder::DELIMITER_KEY => $this->delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
            BaseNormalizer::EXPORT_VARIANT => $variant,
            BaseNormalizer::IS_EXPORT_NORMALIZER => true,
        ];

        if (null !== $this->step) {
            $context['step'] = $this->step;
        }

        $content = $this->serializer->serialize(
            data: $data,
            format: CsvEncoder::FORMAT,
            context: $context
        );

        if ($withHeader && !$append) {
            $this->fileSystem->dumpFile(filename: $path, content: $content);

            $this->style->writeln(messages: "\n<info>Exported the CSV files : {$path}</info>");
        } else {
            $this->fileSystem->appendToFile(filename: $path, content: $content);
        }

        unset($content);
    }
}
