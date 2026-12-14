<?php

namespace Capco\AppBundle\Processor\Comment;

use Capco\AppBundle\Notifier\CommentNotifier;
use Capco\AppBundle\Repository\CommentRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class CommentConfirmAnonymousEmailProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly CommentRepository $commentRepository,
        private readonly CommentNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['commentId'];
        $comment = $this->commentRepository->find(id: $id);
        if (!$comment) {
            throw new \RuntimeException(message: 'Unable to find comment with id : ' . $id);
        }

        $this->notifier->onConfirmAnonymousEmail(comment: $comment);

        return true;
    }
}
