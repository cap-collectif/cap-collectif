<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield "postannexe{$i}" => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $post = new Post();

            yield $post;
            $post->setId(id: "postannexe{$i}");
            $post->setTitle(title: 'Autre news');
            $post->setSlug(slug: "postannexelol-{$i}");
            $post->setBody(body: $fixtures->faker->text(300));
            $post->setIsPublished(isPublished: true);
            $post->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 00:00:00'));
            $post->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 00:00:00'));
            $post->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-02-01 00:00:00'));
            $post->setCreator(creator: $fixtures->getReference(name: 'voter2', class: User::class));
            $post->setMedia(media: null);
            $post->addProposal(proposal: $fixtures->getReference(name: "proposal{$i}", class: Proposal::class));
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield "postAuthor{$i}" => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postAuthor = new PostAuthor();

            yield $postAuthor;
            $postAuthor->setPost(post: $fixtures->getReference(name: "postannexe{$i}", class: Post::class));
            $postAuthor->setAuthor(author: $fixtures->getReference(name: 'voter2', class: User::class));
        };
    }
})();
