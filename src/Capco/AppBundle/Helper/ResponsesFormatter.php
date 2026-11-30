<?php

namespace Capco\AppBundle\Helper;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Overblog\GraphQLBundle\Error\UserError;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class ResponsesFormatter
{
    public function __construct(
        protected AbstractQuestionRepository $questionRepo
    ) {}

    /**
     * @param iterable<AbstractResponse> $responses
     *
     * @return array<int|string, mixed>
     */
    public static function contents(iterable $responses): array
    {
        $contents = [];
        foreach ($responses as $response) {
            $value = match (true) {
                $response instanceof ValueResponse => self::canonicalizeValue($response->getValue()),
                $response instanceof MediaResponse => array_map(
                    static fn (Media $media) => $media->getId(),
                    [...$response->getMedias()]
                ),
                default => null,
            };
            $contents[$response->getQuestion()->getId()] = $value;
        }

        ksort($contents);

        return $contents;
    }

    public function format(array $responses): array
    {
        // we need to set _type for polycollection
        // and position for reordering
        foreach ($responses as &$response) {
            // decode GraphQL id to id
            $response['question'] = GlobalId::fromGlobalId($response['question'])['id'];
            $questionId = (int) $response['question'];
            $question = $this->questionRepo->find($questionId);
            if (!$question) {
                throw new UserError(sprintf('Unknown question with id "%d"', $questionId));
            }
            $questions[] = $question;
            $response['question'] = $question->getId();
            $response['position'] = $question->getPosition();
            if ($question instanceof MediaQuestion) {
                $response[AbstractResponse::TYPE_FIELD_NAME] = 'media_response';
            } else {
                $response[AbstractResponse::TYPE_FIELD_NAME] = 'value_response';
            }
        }

        return $responses;
    }

    private static function canonicalizeValue(mixed $value): mixed
    {
        if (!\is_array($value)) {
            return $value;
        }

        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::canonicalizeValue(...), $value);
    }
}
