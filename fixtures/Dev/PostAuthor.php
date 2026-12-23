<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Organization\Organization;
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

    yield 'postAuthor2' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor2');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post1', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor3' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor3');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post2', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor4' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor4');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post2', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor5' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor5');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post3', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor6' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor6');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post3', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor7' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor7');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post4', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor8' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor8');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post4', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor9' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor9');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post5', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor10' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor10');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post5', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor11' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor11');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post6', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
    };

    yield 'postAuthor12' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor12');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post7', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
    };

    yield 'postAuthor13' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor13');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post8', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
    };

    yield 'postAuthor14' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor14');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post9', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor15' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor15');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post10', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor16' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor16');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post12', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor17' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor17');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post13', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor18' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor18');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post14', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor19' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor19');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post15', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'postAuthor20' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor20');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post16', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'postAuthor21' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor21');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post17', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
    };

    yield 'postAuthor22' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor22');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post18', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userKiroule', class: User::class));
    };

    yield 'postAuthor23' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor23');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post19', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userKiroule', class: User::class));
    };

    yield 'postAuthor24' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor24');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post20', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
    };

    yield 'postAuthor25' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor25');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'post21', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
    };

    yield 'postAuthor26' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor26');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'postWithOwner', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'postAuthor27' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor27');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'postWithOwner2', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'postAuthor28' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor28');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'postWithOwnerOnProposal', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'postAuthor29' => static function (PlatformFixtures $fixtures): Generator {
        $postAuthor = new PostAuthor();

        yield $postAuthor;
        $postAuthor->setId(id: 'postAuthor29');
        $postAuthor->setPost(post: $fixtures->getReference(name: 'postWithOrgaMember', class: Post::class));
        $postAuthor->setAuthor(author: $fixtures->getReference(name: 'organization2', class: Organization::class));
    };
})();
