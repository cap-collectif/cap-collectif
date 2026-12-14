<?php

namespace Capco\AppBundle\EventListener;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Repository\MediaRepository;
use Capco\AppBundle\Service\MediaAccessResolver;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Security;

class MediaDownloadSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly MediaRepository $mediaRepository,
        private readonly MediaAccessResolver $access,
        private readonly ParticipantAuthentication $participantAuthentication,
        private readonly Security $security,
        private readonly Manager $toggles
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::CONTROLLER => 'authorize', KernelEvents::RESPONSE => ['preventCaching', -1024]];
    }

    public function authorize(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get(key: '_route');
        if (!\in_array(needle: $route, haystack: ['app_media_file', 'liip_imagine_filter', 'liip_imagine_filter_runtime'], strict: true)) {
            return;
        }

        $path = $request->attributes->get(key: 'path');
        if ('app_media_file' === $route) {
            $path = preg_replace(pattern: '#^cache/[^/]+/(?:rc/[^/]+/)?#', replacement: '', subject: (string) $path);
        }
        // Only registered media paths can reach either files or image generation.
        if (!preg_match(pattern: '#^([^/]+)/0001/01/([^/]+)$#D', subject: ltrim(string: (string) $path, characters: '/'), matches: $parts)) {
            $event->setController(controller: static fn () => new Response(content: '', status: Response::HTTP_NOT_FOUND));

            return;
        }
        $medias = $this->mediaRepository->findBy(criteria: ['context' => $parts[1], 'providerReference' => $parts[2]]);
        if (!$medias) {
            $event->setController(controller: static fn () => new Response(content: '', status: Response::HTTP_NOT_FOUND));

            return;
        }

        try {
            foreach ($medias as $media) {
                if (Media::VOCAL_CONTRIBUTION_CONTEXT !== $media->getContext()
                    && !$this->toggles->isActive(name: Manager::private_media_read_enforcement)) {
                    continue;
                }
                if ($this->access->isPrivate(media: $media)) {
                    $this->participantAuthentication->authenticate(request: $request);
                }
                if (!$this->access->canView(media: $media, viewer: $this->security->getUser())) {
                    $event->setController(controller: static fn () => new Response(content: '', status: Response::HTTP_FORBIDDEN));

                    return;
                }
            }
        } catch (ParticipantNotFoundException) {
            $event->setController(controller: static fn () => new Response(content: '', status: Response::HTTP_FORBIDDEN));
        }
    }

    public function preventCaching(ResponseEvent $event): void
    {
        if (str_starts_with(haystack: $event->getRequest()->getPathInfo(), needle: '/media/')) {
            $headers = $event->getResponse()->headers;
            $headers->set(key: 'Cache-Control', values: 'private, no-store');
            $headers->remove(key: 'ETag');
            $headers->remove(key: 'Last-Modified');
            $headers->remove(key: 'Expires');
        }
    }
}
