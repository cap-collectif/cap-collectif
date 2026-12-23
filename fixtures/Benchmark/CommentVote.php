<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\CommentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal1CommentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $commentVote = new CommentVote();

            yield $commentVote;
            $commentVote->setId(id: (int) ('9000' . $i));
            $commentVote->setComment(comment: $fixtures->getReference(name: 'proposal1Comment' . $i, class: Comment::class));
            $commentVote->setUser(author: $fixtures->getReference(name: 'voter1', class: User::class));
            $commentVote->setPublishedAt(publishedAt: new DateTime());
        };
    }
})();
