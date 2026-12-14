<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\AppBundle\Service\MediaHtmlReferences;
use Capco\AppBundle\Service\PrivateMediaUpload;
use Doctrine\Bundle\DoctrineBundle\EventSubscriber\EventSubscriberInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use GraphQL\Error\Error;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Security;

class PrivateMediaSubscriber implements EventSubscriberInterface
{
    /** @var array<string, Media> */
    private array $pendingUploads = [];

    public function __construct(private readonly MediaHtmlReferences $html, private readonly PrivateMediaUpload $uploads, private readonly MediaAccessResolver $access, private readonly Security $security) {}

    public function getSubscribedEvents(): array
    {
        return [Events::onFlush, Events::postFlush, Events::onClear];
    }

    public function onFlush(OnFlushEventArgs $event): void
    {
        $this->pendingUploads = [];
        $em = $event->getEntityManager();
        $uow = $em->getUnitOfWork();
        $responses = [...$uow->getScheduledEntityInsertions(), ...$uow->getScheduledEntityUpdates(), ...$uow->getScheduledEntityDeletions()];
        foreach ($uow->getScheduledEntityUpdates() as $entity) {
            if ($entity instanceof AbstractQuestion && (true === ($uow->getEntityChangeSet(entity: $entity)['private'][1] ?? false)
                || true === ($uow->getEntityChangeSet(entity: $entity)['hidden'][1] ?? false))) {
                $responses = [...$responses, ...$em->getRepository(AbstractResponse::class)->findBy(criteria: ['question' => $entity])];
            }
        }
        foreach ([...$uow->getScheduledCollectionUpdates(), ...$uow->getScheduledCollectionDeletions()] as $collection) {
            $responses[] = $collection->getOwner();
        }
        // Public files must stay public; confidential answers need a separate private upload.
        foreach ($responses as $response) {
            if (!$response instanceof MediaResponse || !MediaAccessResolver::isPrivateResponse(response: $response) || $uow->isScheduledForDelete(entity: $response)) {
                continue;
            }
            foreach ($response->getMedias() as $media) {
                if ('1' === $media->getMetadataValue('historical_public_original')
                    || !$uow->isScheduledForInsert(entity: $media) && !$this->access->isPrivate(media: $media)) {
                    $em->clear();

                    throw new Error(message: 'Upload a separate private file for this answer.', nodes: null, source: null, positions: [], path: null, previous: new UserError(message: 'A public file cannot become private.'), extensions: [
                        'code' => 'MEDIA_REUSE_DENIED',
                        'field' => 'medias',
                        'questionId' => GlobalId::toGlobalId(type: 'Question', id: $response->getQuestion()->getId()),
                        'mediaReference' => $media->getProviderReference(),
                    ]);
                }
            }
        }
        // Check existing permissions before adding any new response-based access grant.
        foreach ($responses as $response) {
            if (!$response instanceof ValueResponse || !MediaAccessResolver::isPrivateResponse(response: $response) || !\is_string(value: $response->getValue()) || $uow->isScheduledForDelete(entity: $response)) {
                continue;
            }
            foreach ($this->html->references(html: $response->getValue()) as $media) {
                if (!$this->access->isPrivate(media: $media) || !$this->access->canView(media: $media, viewer: $this->security->getUser())) {
                    $em->clear();

                    throw new Error(message: 'This file cannot be reused in a private answer.', nodes: null, source: null, positions: [], path: null, previous: new UserError(message: 'Upload a separate private file for this answer.'), extensions: [
                        'code' => 'MEDIA_REUSE_DENIED',
                        'field' => 'value',
                        'questionId' => GlobalId::toGlobalId(type: 'Question', id: $response->getQuestion()->getId()),
                        'mediaReference' => $media->getProviderReference(),
                    ]);
                }
            }
        }
        $responseIds = [];
        $medias = [];
        foreach ($responses as $response) {
            if ($response instanceof ValueResponse && MediaAccessResolver::isPrivateResponse(response: $response) && \is_string(value: $response->getValue())) {
                foreach ($this->html->references(html: $response->getValue()) as $media) {
                    if ('1' === $media->getMetadataValue(name: 'private_attachment')) {
                        $metadata = $media->getProviderMetadata() ?? [];
                        $metadata['private_html_responses'] = array_values(array: array_unique(array: [...($metadata['private_html_responses'] ?? []), $response->getId()]));
                        $media->setProviderMetadata(providerMetadata: $metadata);
                        $medias[] = $media;
                        $uow->recomputeSingleEntityChangeSet(class: $em->getClassMetadata(className: Media::class), entity: $media);
                    }
                }
            }
            if (!$response instanceof MediaResponse || !MediaAccessResolver::isPrivateResponse(response: $response)) {
                continue;
            }
            $responseIds[$response->getId()] = $response->getId();
            foreach ($response->getMedias() as $media) {
                $medias[] = $media;
            }
        }
        if ($responseIds) {
            // A cleared or replaced collection may have already lost its snapshot.
            /** @var list<Media> $previousMedias */
            $previousMedias = $em->createQuery(dql: 'SELECT m FROM ' . Media::class . ' m WHERE m.id IN (
                SELECT attached.id FROM ' . MediaResponse::class . ' response JOIN response.medias attached WHERE response.id IN (:responses)
            )')->setParameter(key: 'responses', value: array_values(array: $responseIds))->getResult();
            $medias = [...$medias, ...$previousMedias];
        }

        /** @var Media $media */
        foreach ($medias as $media) {
            if ('1' === $media->getMetadataValue(name: 'historical_public_original')) {
                continue;
            }
            $this->pendingUploads[$media->getId()] = $media;
            if ('1' !== $media->getMetadataValue(name: MediaAccessResolver::PRIVATE_ATTACHMENT)) {
                $media->setMetadataValue(name: MediaAccessResolver::PRIVATE_ATTACHMENT, value: '1');
                $uow->recomputeSingleEntityChangeSet(class: $em->getClassMetadata(className: Media::class), entity: $media);
            }
        }
    }

    public function postFlush(): void
    {
        foreach ($this->pendingUploads as $media) {
            $this->uploads->forget(media: $media);
        }
        $this->pendingUploads = [];
    }

    public function onClear(): void
    {
        $this->pendingUploads = [];
    }
}
