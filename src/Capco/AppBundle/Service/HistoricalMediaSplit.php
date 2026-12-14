<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Doctrine\ORM\EntityManagerInterface;
use Gaufrette\Filesystem;
use Ramsey\Uuid\Uuid;

class HistoricalMediaSplit
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MediaDocumentReferences $documents,
        private readonly MediaPublicationPolicy $policy,
        private readonly MediaHtmlReferences $html,
        private readonly MediaAccessResolver $access,
        private readonly Filesystem $filesystem
    ) {}

    /**
     * @param list<array{class-string, array<string, mixed>}> $references
     *
     * @return array{public: int, private: list<array{object, string}>, classify: bool}
     */
    public function inspect(Media $media, array $references): array
    {
        $result = ['public' => 0, 'private' => [], 'classify' => false];
        if (Media::VOCAL_CONTRIBUTION_CONTEXT === $media->getContext()) {
            return $result;
        }
        $unsupported = null;
        foreach ($this->documents->indexedCandidates(references: $references) as $entity) {
            foreach ($this->documents->references(entity: $entity) as $field => $medias) {
                foreach ($medias as $reference) {
                    if ($reference->getId() !== $media->getId()) {
                        continue;
                    }
                    $public = $this->fieldVisibility(entity: $entity, field: $field);
                    $transferable = ($entity instanceof MediaResponse || $entity instanceof ValueResponse && \is_string(value: $entity->getValue()))
                        && MediaAccessResolver::isPrivateResponse(response: $entity);
                    if (null === $public || !$public && !$transferable) {
                        $unsupported = 'Unsupported confidential or ambiguous reference: ' . $entity::class . '.' . $field;
                        if ($entity instanceof AbstractResponse) {
                            $unsupported .= ' (response ID ' . $entity->getId() . ')';
                        }

                        continue;
                    }
                    if ($public) {
                        ++$result['public'];
                    } else {
                        $result['private'][] = [$entity, $field];
                    }
                }
            }
        }
        // Historical editor uploads may have no privacy marker or attachment association.
        if (!$this->access->isPrivate(media: $media) && !$result['private']) {
            return ['public' => 0, 'private' => [], 'classify' => false];
        }
        if (!$result['public']) {
            foreach ($result['private'] as [$entity]) {
                if ($entity instanceof ValueResponse && ('1' !== $media->getMetadataValue(name: 'private_attachment')
                    || !\in_array(needle: $entity->getId(), haystack: $media->getProviderMetadata()['private_html_responses'] ?? [], strict: true))) {
                    $result['classify'] = true;
                }
            }
        }
        if (1 !== $this->em->getRepository(Media::class)->count(criteria: ['context' => $media->getContext(), 'providerReference' => $media->getProviderReference()])) {
            throw new \RuntimeException(message: 'Ambiguous shared storage path.');
        }
        if (($result['public'] || $result['classify']) && $unsupported) {
            throw new \RuntimeException(message: $unsupported);
        }
        if (($result['public'] || $result['classify']) && !$this->filesystem->has(key: $this->path(media: $media))) {
            throw new \RuntimeException(message: 'Source file is missing.');
        }

        return $result;
    }

    /** @param list<array{class-string, array<string, mixed>}> $references */
    public function apply(Media $media, array $references): ?string
    {
        $connection = $this->em->getConnection();
        $connection->beginTransaction();
        $copyPath = null;
        $createdFile = false;

        try {
            $row = $connection->fetchAssociative(query: 'SELECT * FROM media__media WHERE id = ? FOR UPDATE', params: [$media->getId()]);
            if (!$row) {
                throw new \RuntimeException(message: 'Source media disappeared.');
            }
            $plan = $this->inspect(media: $media, references: $references);
            if (!$plan['public'] && !$plan['classify']) {
                $connection->commit();

                return null;
            }
            $metadata = json_decode(json: (string) $row['provider_metadata'], associative: true) ?: [];
            $privateHtmlResponses = [];
            foreach ($plan['private'] as [$entity]) {
                if ($entity instanceof ValueResponse) {
                    $privateHtmlResponses[] = $entity->getId();
                }
            }
            if (!$plan['public']) {
                $metadata['private_attachment'] = '1';
                $metadata['private_html_responses'] = array_values(array: array_unique(array: [...($metadata['private_html_responses'] ?? []), ...$privateHtmlResponses]));
                $connection->update(table: 'media__media', data: ['provider_metadata' => json_encode(value: $metadata, flags: \JSON_THROW_ON_ERROR)], criteria: ['id' => $media->getId()]);
                $connection->commit();

                return null;
            }
            $copyId = null;
            if ($plan['private']) {
                $copyId = Uuid::uuid5(ns: Uuid::NAMESPACE_URL, name: 'capco-private-copy:' . $media->getId())->toString();
                $reference = 'private-' . $copyId . '.' . pathinfo(path: $media->getProviderReference(), flags: \PATHINFO_EXTENSION);
                $copyPath = (string) $media->getContext() . '/0001/01/' . $reference;
                $bytes = $this->filesystem->read(key: $this->path(media: $media));
                if (!$this->filesystem->has(key: $copyPath)) {
                    $createdFile = true;
                    $this->filesystem->write(key: $copyPath, content: $bytes, overwrite: false);
                }
                if (hash(algo: 'sha256', data: $bytes) !== hash(algo: 'sha256', data: $this->filesystem->read(key: $copyPath))) {
                    throw new \RuntimeException(message: 'Copy verification failed.');
                }
                $copy = $row;
                $copy['id'] = $copyId;
                $copy['provider_reference'] = $reference;
                $copy['provider_metadata'] = json_encode(value: [
                    'private_attachment' => '1',
                    'historical_original_id' => $media->getId(),
                    'private_html_responses' => array_values(array: array_unique(array: $privateHtmlResponses)),
                ], flags: \JSON_THROW_ON_ERROR);
                $connection->insert(table: 'media__media', data: $copy);
                foreach ($plan['private'] as [$entity, $field]) {
                    if ($entity instanceof MediaResponse) {
                        $connection->executeStatement(sql: 'UPDATE responses_medias SET media_id = ? WHERE response_id = ? AND media_id = ?', params: [$copyId, $entity->getId(), $media->getId()]);
                    } elseif ($entity instanceof ValueResponse && 'value' === $field) {
                        $value = $this->html->replace(html: (string) $entity->getValue(), original: $media, newReference: $reference);
                        foreach ($this->html->references(html: $value) as $remaining) {
                            if ($remaining->getId() === $media->getId()) {
                                throw new \RuntimeException(message: 'A private HTML reference could not be rewritten.');
                            }
                        }
                        $mapping = $this->em->getClassMetadata(className: ValueResponse::class);
                        $connection->update(table: $mapping->getTableName(), data: ['value' => json_encode(value: $value, flags: \JSON_THROW_ON_ERROR)], criteria: ['id' => $entity->getId()]);
                    } else {
                        throw new \RuntimeException(message: 'Unsupported private field.');
                    }
                }
                $metadata['historical_private_copy'] = $copyId;
            }
            unset($metadata['private_attachment'], $metadata['published_publicly']);
            $metadata['historical_public_original'] = '1';
            $connection->update(table: 'media__media', data: ['provider_metadata' => json_encode(value: $metadata, flags: \JSON_THROW_ON_ERROR)], criteria: ['id' => $media->getId()]);
            $connection->commit();

            return $copyId;
        } catch (\Throwable $error) {
            $connection->rollBack();
            if ($createdFile && $copyPath && $this->filesystem->has(key: $copyPath)) {
                $this->filesystem->delete(key: $copyPath);
            }

            throw $error;
        } finally {
            $this->em->clear();
        }
    }

    private function path(Media $media): string
    {
        return (string) $media->getContext() . '/0001/01/' . $media->getProviderReference();
    }

    private function fieldVisibility(object $entity, string $field): ?bool
    {
        $filters = $this->em->getFilters();
        if ($entity instanceof AbstractResponse && !MediaAccessResolver::isPrivateResponse(response: $entity)
            && ($proposal = $entity->getProposal()) && $filters->isEnabled(name: 'softdeleted')) {
            // Load the historical parent so the publication policy can check its deletion status.
            $filters->disable(name: 'softdeleted');

            try {
                $this->em->initializeObject(obj: $proposal);
            } finally {
                $filters->enable(name: 'softdeleted');
            }
        }

        return $this->policy->fieldVisibility(entity: $entity, field: $field);
    }
}
