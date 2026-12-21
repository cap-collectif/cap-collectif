<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class DeleteAnonymousReplyMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private Indexer $indexer,
        private Publisher $publisher,
        private GlobalIdResolver $globalIdResolver,
        private ParticipantAuthentication $participantAuthentication,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);

        $reply = $this->getReply(argument: $args);

        $replyId = $args->offsetGet(offset: 'replyId');
        $replyDatabaseId = $reply->getId();
        $questionnaire = $reply->getQuestionnaire();
        $participant = $reply->getParticipant();

        if ($participant instanceof Participant) {
            $participant->removeReply(reply: $reply);
        }

        $this->em->remove($reply);
        $this->em->flush();

        $this->indexer->remove(entityFQN: Reply::class, identifier: $replyDatabaseId);
        $this->indexer->finishBulk();

        if ($participant instanceof Participant) {
            $this->indexer->index(entityFQN: Participant::class, identifier: $participant->getId());
            $this->indexer->finishBulk();
        }

        if ($questionnaire && $questionnaire->isNotifyResponseDelete()) {
            $step = $reply->getStep();
            $this->publisher->publish(
                messageType: 'questionnaire.reply',
                message: new Message(
                    body: json_encode(value: [
                        'reply' => [
                            'author_slug' => '',
                            'deleted_at' => (new \DateTimeImmutable(datetime: 'now'))->format(format: 'Y-m-d H:i:s'),
                            'project_title' => $step->getProject()->getTitle(),
                            'questionnaire_step_title' => $step->getTitle(),
                            'questionnaire_id' => $questionnaire->getId(),
                            'author_name' => '',
                            'is_anon_reply' => true,
                        ],
                        'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_DELETE_STATE,
                    ])
                )
            );
        }

        return ['replyId' => $replyId, 'questionnaire' => $questionnaire];
    }

    private function getReply(Argument $argument): Reply
    {
        $replyId = $argument->offsetGet(offset: 'replyId');

        $participant = $this->participantAuthentication->getParticipant();
        if (!$participant) {
            throw new UserError(message: 'Participant not found.');
        }

        /** * @var Reply $reply  */
        $reply = $this->globalIdResolver->resolve(uuidOrGlobalId: $replyId, userOrAnon: $participant);

        if (null === $reply) {
            throw new UserError(message: 'Reply not found');
        }

        $replyParticipant = $reply->getParticipant();
        if (null === $replyParticipant) {
            throw new UserError(message: 'Reply is not anonymous');
        }

        if ($replyParticipant->getId() !== $participant->getId()) {
            throw new UserError(message: 'Given token does not match corresponding Participant');
        }

        return $reply;
    }
}
