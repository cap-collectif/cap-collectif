<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\CommentVote;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'commentVote1' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 90001);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'evComment1', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user1', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 00:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 00:00:00'));
    };

    foreach (range(start: 2, end: 50) as $i) {
        yield 'commentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $commentVote = new CommentVote();

            yield $commentVote;
            $commentVote->setId(id: (int) ('9000' . $i));
            $commentVote->setComment(comment: $fixtures->getReference(name: 'evComment' . $i, class: Comment::class));
            $commentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $commentVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $commentVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    foreach (range(start: 1, end: 50) as $i) {
        yield 'proposalCommentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $commentVote = new CommentVote();

            yield $commentVote;
            $commentVote->setId(id: (int) ('9100' . $i));
            $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment' . $i, class: Comment::class));
            $commentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $commentVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $commentVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-02-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }

    yield 'proposalCommentVote51' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 910051);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment59', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 05:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 05:00:00'));
    };

    yield 'proposalCommentVote52' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 910052);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment59', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 06:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 06:00:00'));
    };

    yield 'proposalCommentVote53' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 910053);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment36', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 07:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 07:00:00'));
    };

    yield 'proposalCommentVote54' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 910054);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment36', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user2', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 08:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 08:00:00'));
    };

    yield 'proposalCommentVote55' => static function (PlatformFixtures $fixtures): Generator {
        $commentVote = new CommentVote();

        yield $commentVote;
        $commentVote->setId(id: 910055);
        $commentVote->setComment(comment: $fixtures->getReference(name: 'proposalComment71', class: Comment::class));
        $commentVote->setUser(author: $fixtures->getReference(name: 'user4', class: User::class));
        $commentVote->setPublishedAt(publishedAt: new DateTime(datetime: '2015-01-01 09:00:00'));
        $commentVote->setCreatedAt(createdAt: new DateTime(datetime: '2015-01-01 09:00:00'));
    };

    foreach (range(start: 56, end: 60) as $i) {
        yield 'commentVote' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $commentVote = new CommentVote();

            yield $commentVote;
            $commentVote->setId(id: (int) ('9000' . $i));
            $commentVote->setComment(comment: $fixtures->getReference(name: 'pComment58', class: Comment::class));
            $commentVote->setUser(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $commentVote->setPublishedAt(publishedAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
            $commentVote->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-01 00:00:00'))->modify(modifier: "+ {$i} minutes"));
        };
    }
})();
