<?php

namespace Capco\AppBundle\GraphQL\Resolver\Response;

use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class ResponseValueResolver implements QueryInterface
{
    public function __invoke(ValueResponse $response): ?string
    {
        /** @var AbstractQuestion $question */
        $question = $response->getQuestion();
        // Multiple choice question value is encoded in JSON.
        if ($question instanceof MultipleChoiceQuestion) {
            if ('select' === $question->getInputType()) {
                return $response->getValue();
            }
            // encodes characters correctly
            $value = json_encode(value: $response->getValue(), flags: \JSON_UNESCAPED_UNICODE);

            return '"null"' !== $value ? $value : null;
        }

        return $response->getValue();
    }
}
