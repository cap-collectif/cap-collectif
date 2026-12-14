<?php

namespace Capco\AppBundle\Processor\Comment;

use Capco\AppBundle\Notifier\CommentNotifier;
use Capco\AppBundle\Repository\CommentRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class CommentModerationNotifAdminProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly CommentNotifier $notifier,
        private readonly CommentRepository $commentRepository
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['commentId'];
        $comment = $this->commentRepository->find(id: $id);
        if (!$comment) {
            throw new \RuntimeException(message: 'Unable to find comment with id : ' . $id);
        }

        $this->notifier->onModerationNotifAdmin(comment: $comment);

        return true;
    }
}
