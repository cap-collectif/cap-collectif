<?php

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\Reply;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

class CapcoAnonReplyDecoder
{
    /**
     * @return array<array<string, array{'token': string, 'replyId': string}>>
     *                                                                         return the decoded cookie with base64 IDs converted to database id
     */
    public function decode(string $anonReplyBase64): array
    {
        $questionnaireIds = json_decode(json: base64_decode(string: $anonReplyBase64), associative: true) ?? [];

        $decodedCookie = [];
        foreach ($questionnaireIds as $questionnaireBase64Id => $replies) {
            $questionnaireId = GlobalId::fromGlobalId(globalId: $questionnaireBase64Id)['id'] ?? '';
            if (!$questionnaireId) {
                continue;
            }
            $decodedCookie[$questionnaireId] = $this->decodeReplies(replies: $replies);
        }

        return $decodedCookie;
    }

    /**
     * @param array<Reply> $replies
     *
     * @return array<array{'token': string, 'replyId': string}>
     */
    private function decodeReplies(array $replies): array
    {
        $mappedReplies = [];

        foreach ($replies as $key => $reply) {
            $mappedReplies[$key] = [
                'token' => $reply['token'],
                'replyId' => GlobalId::fromGlobalId(globalId: $reply['replyId'])['id'],
            ];
        }

        return $mappedReplies;
    }
}
