<?php

namespace Capco\AppBundle\Helper;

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
                $response instanceof ValueResponse => self::canonicalizeValue(value: $response->getValue()),
                $response instanceof MediaResponse => self::mediaIds(response: $response),
                default => null,
            };
            $contents[$response->getQuestion()->getId()] = $value;
        }

        ksort(array: $contents);

        return $contents;
    }

    public function format(array $responses): array
    {
        // we need to set _type for polycollection
        // and position for reordering
        foreach ($responses as &$response) {
            // decode GraphQL id to id
            $response['question'] = GlobalId::fromGlobalId(globalId: $response['question'])['id'];
            $questionId = (int) $response['question'];
            $question = $this->questionRepo->find(id: $questionId);
            if (!$question) {
                throw new UserError(message: sprintf('Unknown question with id "%d"', $questionId));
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

    /** @return array<int|string, null|string> */
    private static function mediaIds(MediaResponse $response): array
    {
        $ids = [];
        foreach ([...$response->getMedias()] as $key => $media) {
            $ids[$key] = $media->getId();
        }

        return $ids;
    }

    private static function canonicalizeValue(mixed $value): mixed
    {
        if (!\is_array(value: $value)) {
            return $value;
        }

        if (!array_is_list(array: $value)) {
            ksort(array: $value, flags: SORT_STRING);
        }

        $mappedValue = [];

        foreach ($value as $key => $item) {
            $mappedValue[$key] = self::canonicalizeValue(value: $item);
        }

        return $mappedValue;
    }
}
