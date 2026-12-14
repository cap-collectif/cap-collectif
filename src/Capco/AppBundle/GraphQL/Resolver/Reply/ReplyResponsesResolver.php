<?php

namespace Capco\AppBundle\GraphQL\Resolver\Reply;

use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResponsesResolverTrait;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\UserBundle\Util\TokenGenerator;
use GraphQL\Type\Definition\ResolveInfo;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ReplyResponsesResolver implements QueryInterface
{
    use ResponsesResolverTrait;

    public function __construct(
        AbstractQuestionRepository $abstractQuestionRepository,
        AbstractResponseRepository $abstractResponseRepository,
        TokenGenerator $tokenGenerator,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {
        $this->abstractQuestionRepository = $abstractQuestionRepository;
        $this->abstractResponseRepository = $abstractResponseRepository;
        $this->tokenGenerator = $tokenGenerator;
    }

    public function __invoke(Reply $reply, $viewer, \ArrayObject $context, ResolveInfo $info): iterable
    {
        if (!$this->resultsAccess->canViewReply(reply: $reply, viewer: $viewer, context: $context, participant: null, info: $info)) {
            return [];
        }

        $responses = [];

        if (false === $reply->isAnonymous()) {
            $responses = $this->filterVisibleResponses(
                responses: $this->getResponsesForReply(reply: $reply),
                author: $reply->getAuthor(),
                viewer: $viewer,
                context: $context,
                canViewPrivateResponses: $this->resultsAccess->canViewResults(questionnaire: $reply->getQuestionnaire(), context: $context)
            );
        } elseif ($reply->isAnonymous()) {
            $responses = $this->getResponsesForReply(reply: $reply);
        }

        $iterator = $responses->getIterator();
        $responsesArray = iterator_to_array(iterator: $iterator);

        usort(array: $responsesArray, callback: fn ($a, $b) => $a->getQuestion()->getPosition() - $b->getQuestion()->getPosition());

        return $responsesArray;
    }
}
