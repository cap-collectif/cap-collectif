<?php

namespace Capco\AppBundle\Service;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\SessionWithJsonHandler;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Serializer\SerializerInterface;

class OpenIDBackchannel
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly SessionWithJsonHandler $redisSessionHandler,
        private readonly EntityManagerInterface $entityManager,
        private readonly SerializerInterface $serializer,
        private readonly string $env,
        private readonly string $backChannelSecret,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(Request $request, string $token): JsonResponse
    {
        if (!$this->checkToken(secret: $token)) {
            $this->logger->error(message: __METHOD__ . "token {$token} UNAUTHORIZED");

            return $this->json(
                data: [
                    'success' => false,
                    'reason' => 'UNAUTHORIZED',
                ],
                status: 403
            );
        }

        $content = $request->getContent();

        $accessToken = explode(separator: 'logout_token=', string: $content)[1];

        [$user, $openIdSID] = $this->findUser(accessToken: $accessToken);
        if (!$user instanceof User) {
            $this->logger->error(message: __METHOD__ . 'USER_NOT_FOUND');

            return $this->json(
                data: [
                    'success' => false,
                    'reason' => 'USER_NOT_FOUND',
                ],
                status: 404
            );
        }
        if (!$user->hasOpenIdSession(openIdSID: $openIdSID)) {
            $this->logger->error(message: __METHOD__ . "{$openIdSID} BAD_CREDENTIAL");

            return $this->json(
                data: [
                    'success' => false,
                    'reason' => 'BAD_CREDENTIAL',
                ],
                status: 403
            );
        }

        return $this->processToDeleteUserRedisSession(user: $user, openIdSID: $openIdSID);
    }

    public static function getUserInfoFromAccessToken(string $accessToken): array
    {
        $userInfoBase64Encoded = explode(separator: '.', string: $accessToken)[1];
        $userInfoJsonEncoded = base64_decode(string: $userInfoBase64Encoded);

        return json_decode(json: $userInfoJsonEncoded, associative: true);
    }

    public function findUser(string $accessToken): array
    {
        $userInfo = self::getUserInfoFromAccessToken(accessToken: $accessToken);

        return [
            $this->userRepository->findOneByOpenIdSID(openIdSID: $userInfo['sid']),
            $userInfo['sid'],
        ];
    }

    public function processToDeleteUserRedisSession(
        User $user,
        string $openIdSID,
        bool $flush = true
    ): JsonResponse {
        $sessionId = $user->getSessionFromOpenIdSessionId(openIdSID: $openIdSID);
        // already disconnected, return success
        if (!$sessionId) {
            return $this->json(
                data: [
                    'success' => true,
                    'reason' => null,
                ],
                status: 201
            );
        }
        $redis = $this->redisSessionHandler->getRedis();
        $redisKey = $redis->get(key: $sessionId);
        $success = $redis->del(key: $redisKey);
        if ($success) {
            $user->removeOpenIdSession(openIdSID: $openIdSID);
            if ($flush) {
                $this->entityManager->flush();
            }
        }

        return $this->json(
            data: [
                'success' => (bool) $success,
                'reason' => null,
            ],
            status: 201
        );
    }

    protected function json(
        $data,
        int $status = 200,
        array $headers = [],
        array $context = []
    ): JsonResponse {
        $json = $this->serializer->serialize(
            data: $data,
            format: 'json',
            context: array_merge(
                [
                    'json_encode_options' => JsonResponse::DEFAULT_ENCODING_OPTIONS,
                ],
                $context
            )
        );

        return new JsonResponse(data: $json, status: $status, headers: $headers, json: true);
    }

    private function checkToken(string $secret): bool
    {
        // if we dont have changed the default token, we cant access at this route
        if (\in_array(needle: $this->backChannelSecret, haystack: ['secret', 'INSERT_REAL_SECRET', ''])) {
            throw new AccessDeniedException(message: 'Please change the secret');
        }

        if ($secret !== $this->backChannelSecret) {
            return false;
        }

        return true;
    }
}
