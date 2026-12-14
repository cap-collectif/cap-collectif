<?php

declare(strict_types=1);

namespace Capco\AppBundle\Service;

use Capco\AppBundle\Entity\AbstractProposalVote;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\UserBundle\Authenticator\MagicLinkAuthenticator;
use Capco\UserBundle\Entity\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ProposalVoteCancellationToken
{
    public const ACCOUNT_LIFETIME = 86400;
    private const PURPOSE = 'cancel-proposal-vote';

    public function __construct(private readonly ConfigFileSystem $filesystem) {}

    public function issue(AbstractProposalVote $vote, Participant|User $voter): string
    {
        $privateKey = $this->filesystem->get('jwt/private.pem')->getContent();

        return JWT::encode([
            'purpose' => self::PURPOSE,
            'voteId' => $vote->getId(),
            'stepId' => $vote->getStep()->getId(),
            'proposalId' => $vote->getProposal()->getId(),
            'account' => $voter instanceof User,
            'userId' => $voter instanceof User ? $voter->getId() : null,
            'issuedAt' => time(),
            'recipient' => $this->recipientFingerprint($voter, $privateKey),
        ], $privateKey, MagicLinkAuthenticator::JWT_ENCRYPTION_ALGORITHM);
    }

    public function read(string $token): ?\stdClass
    {
        $publicKey = $this->filesystem->get('jwt/public.pem')->getContent();

        try {
            $payload = JWT::decode($token, new Key($publicKey, MagicLinkAuthenticator::JWT_ENCRYPTION_ALGORITHM));
        } catch (\DomainException|\InvalidArgumentException|\UnexpectedValueException) {
            return null;
        }

        return self::PURPOSE === ($payload->purpose ?? null) ? $payload : null;
    }

    public function matchesRecipient(\stdClass $payload, Participant|User $voter): bool
    {
        if ($payload->account !== ($voter instanceof User) || !$voter->isEmailConfirmed() || $voter->isAnonymized()) {
            return false;
        }

        $privateKey = $this->filesystem->get('jwt/private.pem')->getContent();

        return hash_equals($payload->recipient, $this->recipientFingerprint($voter, $privateKey));
    }

    private function recipientFingerprint(Participant|User $voter, string $privateKey): string
    {
        $credential = $voter instanceof Participant ? $voter->getToken() : $voter->getPassword();

        return hash_hmac('sha256', json_encode([$voter->getId(), $voter->getEmail(), $credential], \JSON_THROW_ON_ERROR), $privateKey);
    }
}
