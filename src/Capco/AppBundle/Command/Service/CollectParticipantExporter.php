<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\BaseNormalizer;
use Capco\AppBundle\Command\Serializer\ParticipantNormalizer;
use Capco\AppBundle\Command\Service\FilePathResolver\ParticipantsFilePathResolver;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;

class CollectParticipantExporter extends ParticipantExporter
{
    protected EntityManagerInterface $entityManager;

    public function __construct(
        private readonly ParticipantNormalizer $participantNormalizer,
        EntityManagerInterface $entityManager,
        Filesystem $fileSystem,
        private readonly ParticipantsFilePathResolver $participantsFilePathResolver,
    ) {
        $this->serializer = $this->initializeSerializer();

        parent::__construct(entityManager: $entityManager, serializer: $this->serializer, fileSystem: $fileSystem);
    }

    /**
     * @param array< Participant|User > $participants
     */
    public function exportCollectParticipants(CollectStep $collectStep, array $participants, ?string $delimiter, bool $withHeaders, bool $append, OutputInterface $output): void
    {
        $this->setDelimiter(delimiter: $delimiter);

        $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->participantsFilePathResolver->getSimplifiedExportPath(step: $collectStep);
        $paths[ExportVariantsEnum::FULL->value] = $this->participantsFilePathResolver->getFullExportPath(step: $collectStep);

        $this->setStep(step: $collectStep);
        $this->exportParticipants(participants: $participants, paths: $paths, withHeaders: $withHeaders, append: $append);
    }

    /**
     * @param array< Participant|User > $data
     */
    protected function write(string $path, array $data, bool $withHeader, ExportVariantsEnum $variant, bool $append): void
    {
        $context = [
            CsvEncoder::DELIMITER_KEY => $this->delimiter,
            CsvEncoder::OUTPUT_UTF8_BOM_KEY => $withHeader,
            CsvEncoder::NO_HEADERS_KEY => !$withHeader,
            BaseNormalizer::EXPORT_VARIANT => $variant,
            BaseNormalizer::IS_EXPORT_NORMALIZER => true,
        ];

        $isFullExport = ExportVariantsEnum::isFull(variant: $variant);

        if (!$isFullExport) {
            $data = array_filter(array: $data, callback: function (Participant|User $participant) {
                foreach ($participant->getVotes() as $vote) {
                    $step = $vote->getStep();

                    if ('collect' === $step?->getType()
                        && true === $vote->getIsAccounted()
                        && $step->getSlug() === $this->step->getSlug()) {
                        return true;
                    }
                }

                return $participant->getProposals()->exists(
                    p: fn ($key, Proposal $proposal) => $this->shouldExportProposalInSimplifiedVariant(proposal: $proposal)
                );
            });

            $data = array_values(array: $data);

            if (!$data) {
                return;
            }
        }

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

    private function initializeSerializer(): Serializer
    {
        return new Serializer(
            normalizers: [$this->participantNormalizer],
            encoders: [new CsvEncoder()]
        );
    }

    private function shouldExportProposalInSimplifiedVariant(Proposal $proposal): bool
    {
        if (null === $this->step) {
            return false;
        }

        return $proposal->getProposalForm()->getStep()?->getId() === $this->step->getId()
            && $proposal->isPublished()
            && !$proposal->isDraft()
            && !$proposal->isTrashed()
            && !$proposal->isDeleted();
    }
}
