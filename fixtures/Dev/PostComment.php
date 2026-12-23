<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostComment;

return (static function (): Generator {
    foreach (range(start: 1, end: 5) as $i) {
        yield 'pComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postComment = new PostComment();

            yield $postComment;
            $postComment->setId(id: 'postComment' . $i);
            $postComment->setPost(post: $fixtures->getReference(name: 'post3', class: Post::class));
            $postComment->setAuthor(author: $fixtures->getReference(name: 'user3', class: Author::class));
            $postComment->setBody(body: 'Commentaire n°' . $i);
            $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days");
            $postComment->setPublishedAt(publishedAt: $publishedAt);
            $postComment->setCreatedAt(value: $publishedAt);
            $postComment->setUpdatedAt(value: $publishedAt);
            $postComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 6, end: 50) as $i) {
        yield 'pComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postComment = new PostComment();

            yield $postComment;
            $postComment->setId(id: 'postComment' . $i);
            $postComment->setPost(post: $fixtures->getReference(name: 'post1', class: Post::class));
            $postComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
            $postComment->setBody(body: 'Commentaire n°' . $i);
            $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: "+ {$i} days");
            $postComment->setPublishedAt(publishedAt: $publishedAt);
            $postComment->setCreatedAt(value: $publishedAt);
            $postComment->setUpdatedAt(value: $publishedAt);
            $postComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    yield 'postCommentProjectAdminNews' => static function (PlatformFixtures $fixtures): Generator {
        $postComment = new PostComment();

        yield $postComment;
        $postComment->setId(id: 'postCommentProjectAdminNews');
        $postComment->setPost(post: $fixtures->getReference(name: 'postWithOwnerOnProposal', class: Post::class));
        $postComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
        $postComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $postComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
        $postComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
        $postComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
        $postComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    foreach (range(start: 56, end: 60) as $i) {
        yield 'pComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postComment = new PostComment();

            yield $postComment;
            $postComment->setId(id: 'pComment' . $i);
            $postComment->setPost(post: $fixtures->getReference(name: 'post22', class: Post::class));
            $postComment->setAuthor(author: $fixtures->getReference(name: 'user6', class: Author::class));
            $postComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $postComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
            $postComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
            $postComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
            $postComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }
})();
