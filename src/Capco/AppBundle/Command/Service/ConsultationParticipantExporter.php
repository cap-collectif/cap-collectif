<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\ParticipantNormalizer;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;

class ConsultationParticipantExporter extends ParticipantExporter
{
    public const BATCH_SIZE = 1000;

    public function __construct(
        private readonly UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        Filesystem $fileSystem,
        private readonly ParticipantNormalizer $participantNormalizer,
        private readonly LoggerInterface $logger
    ) {
        $this->serializer = $this->initializeSerializer();

        parent::__construct(entityManager: $entityManager, serializer: $this->serializer, fileSystem: $fileSystem);
    }

    /**
     * @param array<int, string>    $participantsIds
     * @param array<string, string> $paths
     */
    public function exportConsultationParticipants(
        array $participantsIds,
        array $paths,
        ?string $delimiter = null
    ): void {
        $this->setDelimiter(delimiter: $delimiter);

        if ($this->shouldExport(paths: $paths, participantsIds: $participantsIds)) {
            $participants = $this->userRepository->findBy(criteria: ['id' => $participantsIds]);
            $this->exportParticipantsInBatches(participants: $participants, paths: $paths);
        }
    }

    private function initializeSerializer(): SerializerInterface
    {
        return new Serializer(
            normalizers: [$this->participantNormalizer],
            encoders: [new CsvEncoder()]
        );
    }

    /**
     * @param User[]                $participants
     * @param array<string, string> $paths
     */
    private function exportParticipantsInBatches(
        array $participants,
        array $paths
    ): void {
        $withHeader = true;

        foreach (array_chunk(array: $participants, length: self::BATCH_SIZE) as $participantsChunk) {
            $this->exportParticipants(
                participants: $participantsChunk,
                paths: $paths,
                withHeaders: $withHeader
            );
            $withHeader = false;
        }
    }

    /**
     * @param array<string, string> $paths
     * @param array<int, string>    $participantsIds
     */
    private function shouldExport(array $paths, array $participantsIds): bool
    {
        if (!$this->participantNormalizer->hasUsageNameHeaders(path: $paths[ExportVariantsEnum::SIMPLIFIED->value], delimiter: $this->delimiter)
            || !$this->participantNormalizer->hasUsageNameHeaders(path: $paths[ExportVariantsEnum::FULL->value], delimiter: $this->delimiter)) {
            return true;
        }

        $oldestUpdateDate = $this->getOldestUpdateDate(paths: $paths);

        try {
            return $this->userRepository->hasNewParticipantsForAConsultation(participantsIds: $participantsIds, mostRecentFileModificationDate: $oldestUpdateDate);
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());

            return false;
        }
    }
}
