<?php

namespace Capco\AppBundle\Repository\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVoteToken;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

/**
 * @method null|DebateVoteToken find($id, $lockMode = null, $lockVersion = null)
 *
 * @phpstan-method null|DebateVoteToken findOneBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null)
 *
 * @method DebateVoteToken[] findAll()
 *
 * @phpstan-method DebateVoteToken[]    findBy(array<string, mixed> $criteria, array<string, string>|null $orderBy = null, $limit = null, $offset = null)
 */
class DebateVoteTokenRepository extends EntityRepository
{
    public function getUserDebateToken(User $user, Debate $debate): ?DebateVoteToken
    {
        return $this->findOneBy(criteria: [
            'user' => $user,
            'debate' => $debate,
        ]);
    }
}
