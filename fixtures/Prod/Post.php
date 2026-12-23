<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'post1' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setTitle(title: 'Exemple d’article');
        $post->setAbstract(abstract: $fixtures->faker->text(150));
        $post->setBody(body: '<p><text(1500)></p><br><p><text(1500)></p>');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: new DateTime(datetime: 'now'));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject2', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
    };
})();
