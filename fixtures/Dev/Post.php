<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Theme;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'post1' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post1');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'post2' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post2');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'post3' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post3');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'post4' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post4');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'post5' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post5');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: $fixtures->getReference(name: 'MediaProject1', class: Media::class));
        $post->addProject(project: $fixtures->getReference(name: 'p1', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
    };

    yield 'post6' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post6');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post7' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post7');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post8' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post8');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-03')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user2', class: User::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post9' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post9');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2070-11-05 00:00:00')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post10' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post10');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-05 00:00:01')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p2', class: Project::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post12' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post12');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-05 00:00:01')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: null);
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post13' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post13');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-05 00:00:01')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: null);
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post14' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post14');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-05 00:00:01')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: null);
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post15' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post15');
        $post->setIsPublished(isPublished: true);
        $post->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-11-05 00:00:01')));
        $post->setCreator(creator: $fixtures->getReference(name: 'user1', class: User::class));
        $post->setMedia(media: null);
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
    };

    yield 'post16' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post16');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2019-01-01 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'user4', class: User::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme1', class: Theme::class));
        $post->addTheme(theme: $fixtures->getReference(name: 'theme2', class: Theme::class));
        $post->setMedia(media: null);
        $post->addProject(project: $fixtures->getReference(name: 'p19', class: Project::class));
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
    };

    yield 'post17' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post17');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userIan', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };

    yield 'post18' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post18');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userKiroule', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };

    yield 'post19' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post19');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userIan', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };

    yield 'post20' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post20');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'user5', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'lePetitCafe', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };

    yield 'post21' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post21');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userIan', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };

    yield 'postWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'postWithOwner');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $post->setMedia(media: null);
        $post->setDisplayedOnBlog(displayedOnBlog: false);
        $post->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
    };

    yield 'postWithOwner2' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'postWithOwner2');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2020-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $post->setMedia(media: null);
        $post->setDisplayedOnBlog(displayedOnBlog: false);
        $post->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
    };

    yield 'postWithOwnerOnProposal' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'postWithOwnerOnProposal');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $post->setMedia(media: null);
        $post->setDisplayedOnBlog(displayedOnBlog: false);
        $post->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $post->addProposal(proposal: $fixtures->getReference(name: 'proposalProjectWithOwner', class: Proposal::class));
    };

    yield 'postWithOrgaMember' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'postWithOrgaMember');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $post->setMedia(media: null);
        $post->setDisplayedOnBlog(displayedOnBlog: false);
        $post->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
    };

    yield 'postWithOrgaMember2' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'postWithOrgaMember2');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2022-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $post->setMedia(media: null);
        $post->setDisplayedOnBlog(displayedOnBlog: false);
        $post->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
    };

    yield 'post22' => static function (PlatformFixtures $fixtures): Generator {
        $post = new Post();

        yield $post;
        $post->setId(id: 'post22');
        $post->setIsPublished(isPublished: true);
        $createdAt = new DateTime(datetime: '2021-01-08 00:00:00');
        $post->setCreatedAt(createdAt: $createdAt);
        $post->setPublishedAt(publishedAt: $createdAt);
        $post->setUpdatedAt(updatedAt: $createdAt);
        $post->setCreator(creator: $fixtures->getReference(name: 'user6', class: User::class));
        $post->setMedia(media: null);
        $post->addProposal(proposal: $fixtures->getReference(name: 'lePetitCafe', class: Proposal::class));
        $post->setDisplayedOnBlog(displayedOnBlog: false);
    };
})();
