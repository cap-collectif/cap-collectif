<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class DeleteUserReplyMutation implements MutationInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly Publisher $publisher,
        private readonly Indexer $indexer,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $id, User $viewer): array
    {
        $reply = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if (!$reply instanceof Reply) {
            throw new UserError(message: 'Reply not found');
        }

        if ($viewer->getId() !== $reply->getAuthor()->getId()) {
            throw new UserError(message: 'You are not the author of this reply');
        }

        $questionnaire = $reply->getQuestionnaire();

        $this->indexer->remove(entityFQN: Reply::class, identifier: $reply->getId());
        $this->indexer->finishBulk();
        $this->indexer->index(entityFQN: User::class, identifier: $viewer->getId());
        $this->indexer->finishBulk();

        $this->em->remove($reply);
        $this->em->flush();

        if ($questionnaire && $questionnaire->isNotifyResponseDelete()) {
            $this->publisher->publish(
                messageType: 'questionnaire.reply',
                message: new Message(
                    body: json_encode(value: [
                        'reply' => [
                            'author_slug' => $reply->getAuthor()->getSlug(),
                            'deleted_at' => (new \DateTimeImmutable(datetime: 'now'))->format(format: 'Y-m-d H:i:s'),
                            'project_title' => $reply
                                ->getStep()
                                ->getProject()
                                ->getTitle(),
                            'questionnaire_step_title' => $reply->getStep()->getTitle(),
                            'questionnaire_id' => $reply->getQuestionnaire()->getId(),
                            'author_name' => $reply->getAuthor()->getUsername(),
                            'is_anon_reply' => false,
                        ],
                        'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_DELETE_STATE,
                    ])
                )
            );
        }

        return ['questionnaire' => $questionnaire, 'replyId' => $id];
    }
}
