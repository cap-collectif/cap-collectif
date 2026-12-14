<?php

namespace Capco\AppBundle\Processor\Comment;

use Capco\AppBundle\Notifier\ProposalAnalysisCommentNotifier;
use Capco\AppBundle\Repository\CommentRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class ProposalAnalysisCommentCreateProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly CommentRepository $commentRepository,
        private readonly ProposalAnalysisCommentNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $id = $json['commentId'];
        $emailsRecipients = $json['emailsRecipients'];
        $comment = $this->commentRepository->find(id: $id);
        if (!$comment) {
            throw new \RuntimeException(message: 'Unable to find comment with id : ' . $id);
        }

        $this->notifier->onCreate(comment: $comment, emailsRecipients: $emailsRecipients);

        return true;
    }
}
