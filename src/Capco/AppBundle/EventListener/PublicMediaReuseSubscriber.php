<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Model\TranslationInterface;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\AppBundle\Service\MediaDocumentReferences;
use Capco\AppBundle\Service\MediaPublicationPolicy;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\PersistentCollection;
use GraphQL\Error\Error;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class PublicMediaReuseSubscriber
{
    public function __construct(private readonly MediaDocumentReferences $documents, private readonly MediaPublicationPolicy $policy, private readonly MediaAccessResolver $access) {}

    public function onFlush(OnFlushEventArgs $event): void
    {
        $em = $event->getEntityManager();
        $uow = $em->getUnitOfWork();
        $insertions = $uow->getScheduledEntityInsertions();
        $validated = [];
        $entities = $insertions + $uow->getScheduledEntityUpdates();
        $collectionSnapshots = [];
        foreach ($uow->getScheduledCollectionUpdates() as $collection) {
            $mapping = $collection->getMapping();
            if (Media::class !== ($mapping['targetEntity'] ?? null)) {
                continue;
            }
            $owner = $collection->getOwner();
            $key = spl_object_id(object: $owner);
            $field = $mapping['fieldName'];
            // Doctrine keeps the old collection in the change set when a form replaces it.
            $previous = $uow->getEntityChangeSet(entity: $owner)[$field] ?? null;
            $original = $previous instanceof PersistentCollection ? $previous : $collection;
            $original->initialize();
            $collectionSnapshots[$key][$field] = $original->getSnapshot();
            $entities[$key] = $owner;
        }
        foreach ($entities as $key => $entity) {
            $changes = array_filter(array: $uow->getEntityChangeSet(entity: $entity), callback: \is_array(...));
            foreach ($this->policy->publicationChecks(entity: $entity, changes: $changes, isNew: isset($insertions[$key])) as [$published, $fields]) {
                $publishedKey = spl_object_id(object: $published);
                if (!isset($validated[$publishedKey])) {
                    $this->validate(entity: $published, event: $event, changedFields: $fields);
                    if (null === $fields) {
                        $validated[$publishedKey] = true;
                    }
                }
            }
            if (isset($validated[$key])) {
                continue;
            }
            $mappedChanges = [];

            foreach ($changes as $key2 => $change) {
                $mappedChanges[$key2] = $change[0];
            }

            $previousValues = ($collectionSnapshots[$key] ?? []) + $mappedChanges;
            $this->validate(entity: $entity, event: $event, changedFields: array_keys(array: $previousValues), previousValues: $previousValues);
        }
    }

    /**
     * @param null|list<string>    $changedFields
     * @param array<string, mixed> $previousValues
     */
    private function validate(object $entity, OnFlushEventArgs $event, ?array $changedFields = null, array $previousValues = []): void
    {
        $owner = $entity instanceof TranslationInterface ? $entity->getTranslatable() : $entity;
        $scheduled = $owner instanceof Post && $owner->getIsPublished();
        if (false === $this->policy->isPublic(entity: $entity) && !$scheduled) {
            return;
        }
        foreach ($this->documents->references(entity: $entity, changedFields: $changedFields, previousValues: $previousValues) as $field => $medias) {
            if (false === $this->policy->fieldVisibility(entity: $entity, field: $field) && !$scheduled) {
                continue;
            }
            foreach ($medias as $media) {
                if ($this->access->isPrivate(media: $media)) {
                    // Discard rejected managed changes so another mutation cannot flush them.
                    $event->getEntityManager()->clear();

                    throw new Error(message: 'PRIVATE_MEDIA_REUSE_DENIED: ' . $field . ' (' . $media->getId() . '). Upload a separate public file.', nodes: null, source: null, positions: [], path: null, previous: new UserError(message: 'Private media cannot be published.'), extensions: [
                        'code' => 'MEDIA_REUSE_DENIED',
                        'field' => $field,
                        'questionId' => $entity instanceof AbstractResponse ? GlobalId::toGlobalId(type: 'Question', id: $entity->getQuestion()->getId()) : null,
                        'mediaReference' => $media->getProviderReference(),
                    ]);
                }
            }
        }
    }
}
