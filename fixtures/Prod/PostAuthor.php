<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostAuthor;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'postAuthor1' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor1');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post1', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };
})();
