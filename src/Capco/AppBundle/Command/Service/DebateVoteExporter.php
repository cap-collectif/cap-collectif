<?php

namespace Capco\AppBundle\Command\Service;

use Capco\AppBundle\Command\Serializer\VoteNormalizer;
use Capco\AppBundle\Command\Service\FilePathResolver\VotesFilePathResolver;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\Repository\DebateVoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Serializer\Encoder\CsvEncoder;
use Symfony\Component\Serializer\Serializer;

class DebateVoteExporter extends DebateExporter
{
    private const BATCH_SIZE = 1000;

    public function __construct(
        private readonly VotesFilePathResolver $voteFilePathResolver,
        private readonly DebateVoteRepository $debateVoteRepository,
        private readonly LoggerInterface $logger,
        protected EntityManagerInterface $entityManager,
        Filesystem $fileSystem,
        private readonly VoteNormalizer $voteNormalizer
    ) {
        $serializer = $this->initializeSerializer();
        parent::__construct(entityManager: $this->entityManager, serializer: $serializer, fileSystem: $fileSystem);
    }

    public function exportDebateVotes(Debate $debate, DebateStep $debateStep, ?string $delimiter = null): void
    {
        $this->setDelimiter(delimiter: $delimiter);

        $paths[ExportVariantsEnum::SIMPLIFIED->value] = $this->voteFilePathResolver->getSimplifiedExportPath(step: $debateStep);
        $paths[ExportVariantsEnum::FULL->value] = $this->voteFilePathResolver->getFullExportPath(step: $debateStep);

        if ($this->shouldExportDebate(paths: $paths, debate: $debate)) {
            $this->exportVotesInBatches(debate: $debate, paths: $paths);
        }
    }

    private function initializeSerializer(): Serializer
    {
        return new Serializer(
            normalizers: [$this->voteNormalizer],
            encoders: [new CsvEncoder()]
        );
    }

    /**
     * @param array<string, string> $paths
     *
     * @return bool|int
     */
    private function shouldExportDebate(array $paths, Debate $debate)
    {
        if (!file_exists(filename: $paths[ExportVariantsEnum::SIMPLIFIED->value]) || !file_exists(filename: $paths[ExportVariantsEnum::FULL->value])) {
            return true;
        }

        $oldestUpdateDate = $this->getOldestUpdateDate(paths: $paths);

        try {
            return $this->debateVoteRepository->hasNewVotes(debate: $debate, oldestUpdateDate: $oldestUpdateDate);
        } catch (\Exception $e) {
            $this->logger->error(message: $e->getMessage());

            return false;
        }
    }

    /**
     * @param array<string, string> $paths
     */
    private function exportVotesInBatches(Debate $debate, array $paths): void
    {
        $voteOffset = 0;

        do {
            $votes = $this->debateVoteRepository->getDebateVotes(
                debate: $debate,
                offset: $voteOffset,
                limit: self::BATCH_SIZE
            );

            if (empty($votes)) {
                break;
            }

            $this->exportDebates(
                data: $votes,
                paths: $paths,
                withHeaders: 0 === $voteOffset
            );

            $voteOffset += self::BATCH_SIZE;
            $this->entityManager->clear();
        } while (self::BATCH_SIZE === \count(value: $votes));
    }
}
