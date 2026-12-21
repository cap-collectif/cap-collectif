<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Notifier\QuestionnaireReplyNotifier;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

class StarResponseMutation implements MutationInterface
{
    use MutationTrait;

    final public const RESPONSE_NOT_FOUND = 'RESPONSE_NOT_FOUND';
    final public const ALREADY_STARRED = 'ALREADY_STARRED';

    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected GlobalIdResolver $globalIdResolver,
        protected Publisher $publisher
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $argument, User $viewer): array
    {
        $this->formatInput(input: $argument);

        try {
            $response = $this->getResponse(argument: $argument, viewer: $viewer);
            $this->checkNotAlreadyStarred(response: $response, viewer: $viewer);
            $viewer->addStarredResponse(response: $response);
            $this->entityManager->flush();
            $this->publish(response: $response);
        } catch (UserError $error) {
            return ['error' => $error->getMessage()];
        }

        return ['response' => $response];
    }

    protected function isStarred(AbstractResponse $response, User $viewer): bool
    {
        return $viewer->getStarredResponses()->contains(element: $response);
    }

    protected function getResponse(Argument $argument, User $viewer): AbstractResponse
    {
        $response = $this->globalIdResolver->resolve(uuidOrGlobalId: $argument->offsetGet(offset: 'responseId'), userOrAnon: $viewer);
        if (!$response instanceof AbstractResponse) {
            throw new UserError(message: self::RESPONSE_NOT_FOUND);
        }

        return $response;
    }

    protected function publish(AbstractResponse $response): void
    {
        if ($response->getReply()) {
            $this->publisher->publish(
                messageType: 'questionnaire.reply',
                message: new Message(
                    body: json_encode(value: [
                        'replyId' => $response->getReply()->getId(),
                        'state' => QuestionnaireReplyNotifier::QUESTIONNAIRE_REPLY_UPDATE_STATE,
                    ])
                )
            );
        }
    }

    private function checkNotAlreadyStarred(AbstractResponse $response, User $viewer): void
    {
        if ($this->isStarred(response: $response, viewer: $viewer)) {
            throw new UserError(message: self::ALREADY_STARRED);
        }
    }
}
