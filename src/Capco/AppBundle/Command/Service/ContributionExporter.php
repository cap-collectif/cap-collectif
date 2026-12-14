<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Service\ExportInterface\ExportableContributionInterface;
use Capco\AppBundle\Command\Service\FilePathResolver\AbstractFilePathResolver;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\SerializerInterface;

class ContributionExporter
{
    final public const CSV_DELIMITER = ';';
    protected SymfonyStyle $style;

    /**
     * @var array<string, null|bool|ExportVariantsEnum|string>
     */
    protected array $context;
    protected ?string $delimiter = self::CSV_DELIMITER;

    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected SerializerInterface $serializer,
        protected readonly Filesystem $fileSystem,
        private readonly AbstractFilePathResolver $filePathResolverContributions
    ) {}

    public function initializeStyle(SymfonyStyle $style): void
    {
        $this->style = $style;
    }

    /**
     * @param array<ExportableContributionInterface> $opinionContributions
     */
    protected function exportContributions(
        array $opinionContributions,
        AbstractStep $step,
        bool $withHeaders,
        bool $append = false
    ): void {
        $this->writeFiles(contributions: $opinionContributions, step: $step, withHeaders: $withHeaders, append: $append);
    }

    /**
     * @param array<ExportableContributionInterface> $contributions
     */
    protected function writeFiles(array $contributions, AbstractStep $step, bool $withHeaders, bool $append = false): void
    {
        $this->write(step: $step, contributions: $contributions, withHeader: $withHeaders, variant: ExportVariantsEnum::FULL, append: $append);
        $this->write(step: $step, contributions: $contributions, withHeader: $withHeaders, variant: ExportVariantsEnum::SIMPLIFIED, append: $append);

        if ($step instanceof QuestionnaireStep) {
            $this->write(step: $step, contributions: $contributions, withHeader: $withHeaders, variant: ExportVariantsEnum::GROUPED, append: $append);
        }
    }

    protected function setDelimiter(?string $delimiter): void
    {
        if ($delimiter) {
            $this->delimiter = $delimiter;
        }
    }

    /**
     * @param array<ExportableContributionInterface> $contributions
     */
    protected function write(AbstractStep $step, array $contributions, bool $withHeader, ExportVariantsEnum $variant, bool $append): void
    {
        $path = match ($variant) {
            ExportVariantsEnum::SIMPLIFIED => $this->filePathResolverContributions->getSimplifiedExportPath(step: $step),
            ExportVariantsEnum::FULL => $this->filePathResolverContributions->getFullExportPath(step: $step),
            ExportVariantsEnum::GROUPED => $this->filePathResolverContributions->getGroupedExportPath(step: $step),
        };

        $this->context = [
            CsvEncoder::DELIMITER_KEY => $this->delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
            BaseNormalizer::EXPORT_VARIANT => $variant,
            BaseNormalizer::IS_EXPORT_NORMALIZER => true,
        ];

        if ([] === $contributions) {
            return;
        }

        $content = $this->serializer->serialize(
            data: $contributions,
            format: CsvEncoder::FORMAT,
            context: $this->context
        );

        if ($withHeader && !$append) {
            $this->fileSystem->dumpFile(filename: $path, content: $content);
        } else {
            $this->fileSystem->appendToFile(filename: $path, content: $content);
        }

        unset($content);
    }
}
