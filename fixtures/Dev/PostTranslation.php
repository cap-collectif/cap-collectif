<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\PostTranslation;
use Capco\AppBundle\Model\TranslatableInterface;

return (static function (): Generator {
    foreach (range(start: 1, end: 5) as $i) {
        yield 'postFr' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'fr-FR');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post FR ' . $i);
            $postTranslation->setAbstract(abstract: 'Résumé du post FR ' . $i);
            $postTranslation->setBody(body: 'Contenu du post FR ' . $i);
        };
    }

    foreach (range(start: 1, end: 5) as $i) {
        yield 'postEn' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'en-GB');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post EN ' . $i);
            $postTranslation->setAbstract(abstract: 'Abstract of post EN ' . $i);
            $postTranslation->setBody(body: 'Body of post EN ' . $i);
        };
    }

    foreach (range(start: 6, end: 8) as $i) {
        yield 'postFr' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'fr-FR');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post FR ' . $i);
            $postTranslation->setAbstract(abstract: 'Résumé du post FR ' . $i);
            $postTranslation->setBody(body: 'Contenu du post FR ' . $i);
        };
    }

    foreach (range(start: 6, end: 8) as $i) {
        yield 'postEn' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'en-GB');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post EN ' . $i);
            $postTranslation->setAbstract(abstract: 'Abstract of post EN ' . $i);
            $postTranslation->setBody(body: 'Body of post EN ' . $i);
        };
    }

    foreach (range(start: 9, end: 10) as $i) {
        yield 'postFr' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'fr-FR');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post FR ' . $i);
            $postTranslation->setAbstract(abstract: 'Résumé du post FR ' . $i);
            $postTranslation->setBody(body: 'Contenu du post FR ' . $i);
        };
    }

    foreach (range(start: 9, end: 10) as $i) {
        yield 'postEn' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'en-GB');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post EN ' . $i);
            $postTranslation->setAbstract(abstract: 'Abstract of post EN ' . $i);
            $postTranslation->setBody(body: 'Body of post EN ' . $i);
        };
    }

    foreach (range(start: 12, end: 15) as $i) {
        yield 'postFr' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'fr-FR');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post FR ' . $i);
            $postTranslation->setAbstract(abstract: 'Résumé du post FR ' . $i);
            $postTranslation->setBody(body: 'Contenu du post FR ' . $i);
        };
    }

    foreach (range(start: 12, end: 15) as $i) {
        yield 'postEn' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $postTranslation = new PostTranslation();

            yield $postTranslation;
            $postTranslation->setLocale(locale: 'en-GB');
            $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post' . $i, class: TranslatableInterface::class));
            $postTranslation->setTitle(title: 'Post EN ' . $i);
            $postTranslation->setAbstract(abstract: 'Abstract of post EN ' . $i);
            $postTranslation->setBody(body: 'Body of post EN ' . $i);
        };
    }

    yield 'postFr16' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post16', class: TranslatableInterface::class));
        $postTranslation->setSlug(slug: 'post-proposal-and-project');
        $postTranslation->setTitle(title: 'Post d\'un projet privé pour admin@test.com');
        $postTranslation->setBody(body: 'Très bien tout ça je valide');
    };

    yield 'postEn16' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post16', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Private project post for admin@test.com');
        $postTranslation->setBody(body: 'Very good, approved by la street');
    };

    yield 'postFr17' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post17', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Post d\'un utilisateur sur sa proposition');
        $postTranslation->setBody(body: 'Très bien tout ça je valide');
    };

    yield 'postFr18' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post18', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Post de welcomatic sur sa proposition');
        $postTranslation->setBody(body: 'Très bien tout ça je valide');
    };

    yield 'postFr19' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post19', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Post de user4 sur sa proposition');
        $postTranslation->setBody(body: 'Très bien tout ça je valide');
    };

    yield 'postEn17' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post17', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'User\'s Post on his own proposal');
        $postTranslation->setBody(body: 'very good that, I validate');
    };

    yield 'postEn18' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post18', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Welcomatic\'s Post on his own proposal');
        $postTranslation->setBody(body: 'very good that, I validate');
    };

    yield 'postEn19' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post19', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'user4\'s Post on his own proposal');
        $postTranslation->setBody(body: 'very good that, I validate');
    };

    yield 'postEn20' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post20', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'user5\'s Post on his own proposal');
        $postTranslation->setBody(body: 'Thx all to help us in covid times. This helping me very much !');
    };

    yield 'postFr20' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post20', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Remerciment');
        $postTranslation->setBody(body: 'Merci à tous de nous aider dans des moment pareil. Ça nous aide beaucoup !');
    };

    yield 'postEn21' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post21', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'First news');
        $postTranslation->setBody(body: 'I am a journalist ! Or not.');
    };

    yield 'postFr21' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'post21', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Mon premier article');
        $postTranslation->setBody(body: 'Je me prends trop pour un journaliste à écrire des articles');
    };

    yield 'postWithOwnerEn1' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwner', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Post title owned by an owner');
        $postTranslation->setBody(body: 'Post body owned by an owner');
    };

    yield 'postWithOwnerFr1' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwner', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Articles avec owner');
        $postTranslation->setBody(body: 'Body de l\'article avec owner');
    };

    yield 'postWithOwnerEn2' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwner2', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Second post owned by an owner');
        $postTranslation->setBody(body: 'Post body owned by an owner2');
    };

    yield 'postWithOwnerFr2' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwner2', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Deuxieme article possédé par un owner');
        $postTranslation->setBody(body: 'Body de l\'article avec owner2');
    };

    yield 'postWithOwnerOnProposalFr' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwnerOnProposal', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Actualité du projet théo');
        $postTranslation->setBody(body: 'Body de l\'actualité du projet théo');
    };

    yield 'postWithOwnerOnProposalEn' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'en-GB');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOwnerOnProposal', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Actuality of the project théo');
        $postTranslation->setBody(body: 'Body of the actuality of the project théo');
    };

    yield 'postWithOrgaMemberFr' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOrgaMember', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Article créer par un membre du giec');
        $postTranslation->setBody(body: 'Body de l\'article');
    };

    yield 'postWithOrgaMember2Fr' => static function (PlatformFixtures $fixtures): Generator {
        $postTranslation = new PostTranslation();

        yield $postTranslation;
        $postTranslation->setLocale(locale: 'fr-FR');
        $postTranslation->setTranslatable(translatable: $fixtures->getReference(name: 'postWithOrgaMember2', class: TranslatableInterface::class));
        $postTranslation->setTitle(title: 'Deuxieme article');
        $postTranslation->setBody(body: 'Body de l\'article');
    };
})();
