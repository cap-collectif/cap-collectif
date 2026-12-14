<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PrivateMediaUpload
{
    private const SESSION_KEY = 'pending_private_media';

    public function __construct(private readonly EntityManagerInterface $em, private readonly RequestStack $requests) {}

    public function isPrivate(?string $questionId): bool
    {
        if (!$questionId) {
            return false;
        }
        $id = GlobalId::fromGlobalId(globalId: $questionId)['id'] ?: $questionId;
        $question = $this->em->find(className: AbstractQuestion::class, id: $id);
        if (!$question) {
            throw new BadRequestHttpException(message: 'Unknown upload question.');
        }

        return $question->isPrivate() || $question->getHidden() || null !== $question->getQuestionnaireAbstractQuestion()?->getQuestionnaire();
    }

    public function remember(Media $media): void
    {
        $request = $this->requests->getCurrentRequest();
        if ($request?->hasSession()) {
            $pending = $request->getSession()->get(name: self::SESSION_KEY, default: []);
            $pending[$media->getId()] = time();
            $request->getSession()->set(name: self::SESSION_KEY, value: array_filter(array: $pending, callback: static fn (int $created): bool => $created > time() - 86400));
        }
    }

    public function ownsPending(Media $media): bool
    {
        $request = $this->requests->getCurrentRequest();

        return $request?->hasSession() && ($request->getSession()->get(name: self::SESSION_KEY, default: [])[$media->getId()] ?? 0) > time() - 86400;
    }

    public function forget(Media $media): void
    {
        $request = $this->requests->getCurrentRequest();
        if ($request?->hasSession()) {
            $pending = $request->getSession()->get(name: self::SESSION_KEY, default: []);
            unset($pending[$media->getId()]);
            $request->getSession()->set(name: self::SESSION_KEY, value: $pending);
        }
    }
}
