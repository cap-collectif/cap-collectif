<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\OpinionAppendixNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionArgumentNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionReportingNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionSourceNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionVersionNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionVersionVoteNormalizer;
use Capco\AppBundle\Command\Serializer\OpinionVoteNormalizer;
use Capco\AppBundle\Command\Service\ExportInterface\ExportableContributionInterface;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionAppendix;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

class ConsultationContributionExporter extends ContributionExporter
{
    /**
     * @var array<string, array<string, bool>>
     */
    private array $writtenExportVariants = [];

    public function __construct(
        protected EntityManagerInterface $entityManager,
        private readonly OpinionNormalizer $opinionNormalizer,
        private readonly OpinionArgumentNormalizer $opinionArgumentNormalizer,
        private readonly OpinionAppendixNormalizer $opinionAppendixNormalizer,
        private readonly OpinionVersionNormalizer $opinionVersionNormalizer,
        private readonly OpinionVoteNormalizer $opinionVoteNormalizer,
        private readonly OpinionVersionVoteNormalizer $opinionVersionVoteNormalizer,
        private readonly OpinionSourceNormalizer $opinionSourceNormalizer,
        private readonly OpinionReportingNormalizer $opinionReportingNormalizer,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        Filesystem $fileSystem,
        private readonly BatchProcessor $batchProcessor
    ) {
        $this->serializer = $this->initializeSerializer();

        parent::__construct(entityManager: $this->entityManager, serializer: $this->serializer, fileSystem: $fileSystem, filePathResolverContributions: $this->contributionsFilePathResolver);
    }

    /**
     * @param Opinion[] $opinions
     */
    public function exportConsultationContributions(
        array $opinions,
        ?string $delimiter,
        ConsultationStep $consultationStep,
        bool $append
    ): void {
        $this->setDelimiter(delimiter: $delimiter);
        $this->exportContributionsInBatches(opinions: $opinions, consultationStep: $consultationStep);
    }

    /**
     * @param Opinion[] $opinions
     */
    private function exportContributionsInBatches(
        array $opinions,
        ConsultationStep $consultationStep
    ): void {
        $progressBar = $this->style->createProgressBar(max: \count(value: $opinions));
        $progressBar->setFormat(
            format: "\n%current%/%max% processed proposal(s)  [%bar%] %percent%%"
            . "\n\nTotal Contributions Processed: %total_processed% contributions"
            . "\nMemory Used: %memory_used%\n"
        );
        $progressBar->setMessage(message: 'processed proposal(s) ');
        $progressBar->setOverwrite(overwrite: false);
        $this->style->newLine(count: 2);

        $totalEntities = 0;
        foreach ($opinions as $opinion) {
            $contributions = $this->getAllContributionsFromOpinionByBatch(opinion: $opinion, totalEntities: $totalEntities);
            $simplifiedContributions = array_values(array: array_filter(
                array: $contributions,
                callback: fn (object $contribution) => $this->isVisibleInSimplifiedExport(contribution: $contribution)
            ));
            $memUse = round(num: memory_get_usage() / 1000000, precision: 2) . 'MB';
            $this->style->writeln(messages: sprintf('Total Contributions Processed for current Opinion: %d (memory used: %s)', \count(value: $contributions), $memUse));
            $this->exportContributionVariants(fullContributions: $contributions, simplifiedContributions: $simplifiedContributions, consultationStep: $consultationStep);

            $progressBar->setMessage(message: $memUse, name: 'memory_used');
            $progressBar->setMessage(message: (string) $totalEntities, name: 'total_processed');
            $progressBar->advance();
            $this->style->newLine(count: 2);
        }
        $this->entityManager->clear();
        $progressBar->finish();
    }

    private function initializeSerializer(): SerializerInterface
    {
        return new Serializer(
            normalizers: [
                $this->opinionNormalizer,
                $this->opinionArgumentNormalizer,
                $this->opinionAppendixNormalizer,
                $this->opinionVoteNormalizer,
                $this->opinionVersionNormalizer,
                $this->opinionVersionVoteNormalizer,
                $this->opinionReportingNormalizer,
                $this->opinionSourceNormalizer,
            ],
            encoders: [new CsvEncoder()],
        );
    }

    /**
     * @return array<ExportableContributionInterface>
     */
    private function getAllContributionsFromOpinionByBatch(Opinion $opinion, int &$totalEntities): array
    {
        $opinionAppendices = $this->batchProcessor->processQueryInBatches(
            entityClass: OpinionAppendix::class,
            alias: 'oa',
            condition: 'oa.opinion = :opinion',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style
        );

        $opinionVotes = $this->batchProcessor->processQueryInBatches(
            entityClass: OpinionVote::class,
            alias: 'ov',
            condition: 'ov.opinion = :opinion AND ov.published = true AND u.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style,
            callback: null,
            conditionJoin: 'ov.user',
            aliasJoin: 'u',
        );

        $opinionArguments = $this->batchProcessor->processQueryInBatches(
            entityClass: Argument::class,
            alias: 'a',
            condition: 'a.opinion = :opinion AND a.published = true AND au.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style,
            callback: null,
            conditionJoin: 'a.author',
            aliasJoin: 'au',
        );

        $opinionArgumentReports = [];
        foreach ($opinionArguments as $argument) {
            $opinionArgumentReports = $this->batchProcessor->processQueryInBatches(
                entityClass: Reporting::class,
                alias: 'r',
                condition: 'r.Argument = :argument AND u.confirmationToken IS NULL',
                parameters: ['argument' => $argument],
                batchSize: 5000,
                output: $this->style,
                callback: null,
                conditionJoin: 'r.Reporter',
                aliasJoin: 'u',
            );
        }

        $opinionVersions = $this->batchProcessor->processQueryInBatches(
            entityClass: OpinionVersion::class,
            alias: 'ov',
            condition: 'ov.parent = :opinion AND ov.published = true AND a.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style,
            callback: null,
            conditionJoin: 'ov.author',
            aliasJoin: 'a',
        );

        $opinionVersionVotes = [];
        $opinionVersionReports = [];
        foreach ($opinionVersions as $opinionVersion) {
            $opinionVersionVotes = $this->batchProcessor->processQueryInBatches(
                entityClass: OpinionVersionVote::class,
                alias: 'ovv',
                condition: 'ovv.opinionVersion = :opinionVersion AND ovv.published = true AND u.confirmationToken IS NULL',
                parameters: ['opinionVersion' => $opinionVersion],
                batchSize: 5000,
                output: $this->style,
                callback: null,
                conditionJoin: 'ovv.user',
                aliasJoin: 'u',
            );

            $opinionVersionReports = $this->batchProcessor->processQueryInBatches(
                entityClass: Reporting::class,
                alias: 'r',
                condition: 'r.opinionVersion = :opinionVersion AND u.confirmationToken IS NULL',
                parameters: ['opinionVersion' => $opinionVersion],
                batchSize: 5000,
                output: $this->style,
                callback: null,
                conditionJoin: 'r.Reporter',
                aliasJoin: 'u',
            );
        }

        $opinionSources = $this->batchProcessor->processQueryInBatches(
            entityClass: Source::class,
            alias: 's',
            condition: 's.opinion = :opinion AND s.published = true AND a.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style,
            callback: null,
            conditionJoin: 's.author',
            aliasJoin: 'a',
        );

        $opinionSourceReports = [];
        foreach ($opinionSources as $source) {
            $opinionSourceReports = $this->batchProcessor->processQueryInBatches(
                entityClass: Reporting::class,
                alias: 'r',
                condition: 'r.Source = :source AND u.confirmationToken IS NULL',
                parameters: ['source' => $source],
                batchSize: 5000,
                output: $this->style,
                callback: null,
                conditionJoin: 'r.Reporter',
                aliasJoin: 'u',
            );
        }

        $opinionReports = $this->batchProcessor->processQueryInBatches(
            entityClass: Reporting::class,
            alias: 'r',
            condition: 'r.Opinion = :opinion AND u.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $this->style,
            callback: null,
            conditionJoin: 'r.Reporter',
            aliasJoin: 'u',
        );

        $contributions = [
            'Opinion' => [$opinion],
            'OpinionAppendix' => $opinionAppendices,
            'OpinionReports' => $opinionReports,
            'OpinionVote' => $opinionVotes,
            'OpinionArguments' => $opinionArguments,
            'OpinionArgumentsReports' => $opinionArgumentReports,
            'OpinionVersion' => $opinionVersions,
            'OpinionVersionReports' => $opinionVersionReports,
            'OpinionVersionVote' => $opinionVersionVotes,
            'OpinionSource' => $opinionSources,
            'OpinionSourceReports' => $opinionSourceReports,
        ];

        foreach ($contributions as $contributionType => $contributionArray) {
            $countContributionsByType = \count(value: $contributionArray);
            $totalEntities += $countContributionsByType;
            if (0 !== $countContributionsByType) {
                $this->style->writeln(messages: sprintf('Batch processing complete, processed %d %s.', $countContributionsByType, $contributionType));
            }
        }

        return array_merge(
            [$opinion],
            $opinionAppendices,
            $opinionReports,
            $opinionVotes,
            $opinionArguments,
            $opinionArgumentReports,
            $opinionVersions,
            $opinionVersionReports,
            $opinionVersionVotes,
            $opinionSources,
            $opinionSourceReports,
        );
    }

    /**
     * @param array<ExportableContributionInterface> $fullContributions
     * @param array<ExportableContributionInterface> $simplifiedContributions
     */
    private function exportContributionVariants(
        array $fullContributions,
        array $simplifiedContributions,
        ConsultationStep $consultationStep
    ): void {
        $this->writeVariant(consultationStep: $consultationStep, contributions: $fullContributions, variant: ExportVariantsEnum::FULL);
        $this->writeVariant(consultationStep: $consultationStep, contributions: $simplifiedContributions, variant: ExportVariantsEnum::SIMPLIFIED);
    }

    /**
     * @param array<ExportableContributionInterface> $contributions
     */
    private function writeVariant(
        ConsultationStep $consultationStep,
        array $contributions,
        ExportVariantsEnum $variant
    ): void {
        if ([] === $contributions) {
            return;
        }

        $stepId = $consultationStep->getId();
        $hasWrittenVariant = $this->writtenExportVariants[$stepId][$variant->value] ?? false;
        $withHeader = !$hasWrittenVariant;

        $this->write(step: $consultationStep, contributions: $contributions, withHeader: $withHeader, variant: $variant, append: $hasWrittenVariant);
        $this->writtenExportVariants[$stepId][$variant->value] = true;
    }

    private function isVisibleInSimplifiedExport(object $contribution): bool
    {
        return !$this->isContributionOrRelatedContributionTrashed(contribution: $contribution);
    }

    private function isContributionOrRelatedContributionTrashed(object $contribution): bool
    {
        if (method_exists(object_or_class: $contribution, method: 'isTrashed') && true === $contribution->isTrashed()) {
            return true;
        }

        if (method_exists(object_or_class: $contribution, method: 'getRelated')) {
            $relatedContribution = $contribution->getRelated();
        } elseif (method_exists(object_or_class: $contribution, method: 'getOpinion')) {
            $relatedContribution = $contribution->getOpinion();
        } elseif (method_exists(object_or_class: $contribution, method: 'getParent')) {
            $relatedContribution = $contribution->getParent();
        } elseif (method_exists(object_or_class: $contribution, method: 'getOpinionVersion')) {
            $relatedContribution = $contribution->getOpinionVersion();
        } else {
            $relatedContribution = null;
        }

        if (\is_object(value: $relatedContribution)) {
            return $this->isContributionOrRelatedContributionTrashed(contribution: $relatedContribution);
        }

        return false;
    }
}
