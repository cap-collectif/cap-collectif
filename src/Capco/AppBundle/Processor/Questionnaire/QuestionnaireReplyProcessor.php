<?php

namespace Capco\AppBundle\Processor\Questionnaire;

use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;
use Capco\AppBundle\Repository\ReplyRepository;
use Swarrot\Broker\Message;
use Swarrot\Processor\ProcessorInterface;

class QuestionnaireReplyProcessor implements ProcessorInterface
{
    public function __construct(
        private readonly ReplyRepository $replyRepository,
        private readonly QuestionnaireReplyNotifier $notifier
    ) {}

    public function process(Message $message, array $options): bool
    {
        $json = json_decode(json: (string) $message->getBody(), associative: true);
        $state = $json['state'];

        switch ($state) {
            case QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_CREATE_STATE:
            case QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_UPDATE_STATE:
                $replyId = $json['replyId'];

                $reply = $this->replyRepository->find(id: $replyId);
                if (!$reply) {
                    throw new \RuntimeException(message: 'Unable to find reply/replyAnonymous with id : ' . $replyId);
                }

                QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_CREATE_STATE === $state
                    ? $this->notifier->onCreate(reply: $reply)
                    : $this->notifier->onUpdate(reply: $reply);

                break;

            case QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_DELETE_STATE:
                $reply = $json['reply'];
                $this->notifier->onDelete(reply: $reply);

                break;

            default:
                throw new \LogicException(message: sprintf('Unknown questionnaire reply state: "%s"', $state));
        }

        return true;
    }
}
