<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Entity\SourceCategory;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'source1' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source1');
        $source->setTitle(title: 'Ma source');
        $source->setBody(body: 'blabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.google.fr');
        $source->setModerationToken(token: 'sourceToken1');
    };

    foreach (range(start: 2, end: 6) as $i) {
        yield 'source' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $source = new Source();

            yield $source;
            $source->setId(id: 'source' . $i);
            $source->setTitle(title: '<p>Source ' . $i . '</p>');
            $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
            $source->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
            $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
            $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory' . ($i - 1), class: SourceCategory::class));
            $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
            $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
            $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
            $source->setLink(link: 'http://www.cap-collectif.com/');
        };
    }

    foreach (range(start: 7, end: 10) as $i) {
        yield 'source' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $source = new Source();

            yield $source;
            $source->setId(id: 'source' . $i);
            $source->setTitle(title: '<p>Source ' . $i . '</p>');
            $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
            $source->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
            $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion4', class: Opinion::class));
            $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory' . ($i - 6), class: SourceCategory::class));
            $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
            $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
            $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
            $source->setLink(link: 'http://www.cap-collectif.com/');
        };
    }

    foreach (range(start: 11, end: 30) as $i) {
        yield 'source' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $source = new Source();

            yield $source;
            $source->setId(id: 'source' . $i);
            $source->setTitle(title: '<p>Source ' . $i . '</p>');
            $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
            $source->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
            $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion4', class: Opinion::class));
            $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
            $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
            $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
            $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
            $source->setLink(link: 'https://www.parlement-et-citoyens.fr/');
        };
    }

    yield 'source31' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source31');
        $source->setTitle(title: 'Source sur une version');
        $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $source->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $source->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.parlement-et-citoyens.fr/');
    };

    yield 'source32' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source32');
        $source->setTitle(title: '<p>Source 32</p>');
        $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $source->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $source->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setLink(link: 'https://toto.fr/');
        $source->setTrashedStatus(status: 'visible');
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setTrashedAt(trashedAt: new DateTime(datetime: '2017-03-01'));
    };

    yield 'source33' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source33');
        $source->setTitle(title: '<p>Source 33</p>');
        $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $source->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory3', class: SourceCategory::class));
        $source->setLink(link: 'https://www.parlement-et-citoyens.fr/');
        $source->setTrashedStatus(status: 'invisible');
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setTrashedAt(trashedAt: new DateTime(datetime: '2017-03-01'));
    };

    yield 'source34' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source34');
        $source->setTitle(title: '<p>Source 34</p>');
        $source->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $source->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion59', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory4', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://toto.fr/');
    };

    yield 'source35' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source35');
        $source->setTitle(title: 'Ma super source');
        $source->setBody(body: 'blablablabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion2', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.google.fr');
    };

    yield 'source36' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source36');
        $source->setTitle(title: 'Ma méga super source');
        $source->setBody(body: 'blablablabla-blablablabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'user5', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion2', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'http://www.bing.com');
    };

    foreach (range(start: 37, end: 40) as $i) {
        yield 'source' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $source = new Source();

            yield $source;
            $source->setId(id: 'source' . $i);
            $source->setTitle(title: 'Source non publiée n°' . $i);
            $source->setBody(body: 'blablablabla-blablablabla');
            $source->setLink(link: 'http://www.bing.com');
            $source->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
            $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion3', class: Opinion::class));
            $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        };
    }

    yield 'source41' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source41');
        $source->setTitle(title: 'Ma source');
        $source->setBody(body: 'blabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'userJean', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.google.fr');
    };

    yield 'source42' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source42');
        $source->setTitle(title: 'Ma source Admin');
        $source->setBody(body: 'blabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.google.fr');
    };

    yield 'source43' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source43');
        $source->setTitle(title: 'Ma source Admin avec vote');
        $source->setBody(body: 'blabla');
        $source->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion1', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory2', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'https://www.google.fr');
    };

    yield 'source44' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source44');
        $source->setTitle(title: 'Je suis la source dans Charmed, fais pas ZARMA tu connais pas.');
        $source->setBody(body: 'Je voulais mettre ce qui avait dans le titre dans le body mais j\'ai bégayé.');
        $source->setAuthor(author: $fixtures->getReference(name: 'user666', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion101', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'http://ourplanet.com');
    };

    yield 'source45' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source45');
        $source->setTitle(title: 'Je suis la source dans Char...., t\'a capté chacal.');
        $source->setBody(body: 'Et la j\'écris juste des trucs qui me passent pas la tête parce que j\'aime pas le lorem ipsum ça enlève le lore.');
        $source->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinion103', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2016-03-01'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2016-03-01'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2016-03-01'));
        $source->setLink(link: 'http://ourplanet.com');
    };

    foreach (range(start: 46, end: 50) as $i) {
        yield 'source' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $source = new Source();

            yield $source;
            $source->setId(id: 'source' . $i);
            $source->setTitle(title: 'Je suis une source d\'une opinion dans une consultation de l\'étape de multi consult.');
            $source->setBody(body: '(pour de vrai, regardez le)');
            $source->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
            $source->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationSecondInFirstSection96', class: Opinion::class));
            $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
            $source->setPublishedAt(publishedAt: (new DateTime(datetime: '2016-03-01 05:00:00'))->modify(modifier: "+ {$i} days"));
            $source->setCreatedAt(createdAt: (new DateTime(datetime: '2016-03-01 05:00:00'))->modify(modifier: "+ {$i} days"));
            $source->setUpdatedAt(updatedAt: (new DateTime(datetime: '2016-03-01 05:00:00'))->modify(modifier: "+ {$i} days"));
            $source->setLink(link: 'https://myanimelist.net/anime/29803/Overlord');
        };
    }

    yield 'source51' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'source51');
        $source->setTitle(title: 'Je suis une source d\'une opinion dans une consultation de l\'étape de multi consult. Regardez');
        $source->setBody(body: '(pour de vrai, regardez le)');
        $source->setAuthor(author: $fixtures->getReference(name: 'user4', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinionMultiConsultationSecondInFirstSection97', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourcecategory1', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setLink(link: 'https://myanimelist.net/anime/37430/Tensei_shitara_Slime_Datta_Ken');
    };

    yield 'sourceEmailing' => static function (PlatformFixtures $fixtures): Generator {
        $source = new Source();

        yield $source;
        $source->setId(id: 'sourceEmailing');
        $source->setTitle(title: 'Source pour emailing');
        $source->setBody(body: 'Intéressant');
        $source->setAuthor(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $source->setOpinion(opinion: $fixtures->getReference(name: 'opinionEmailing1', class: Opinion::class));
        $source->setCategory(category: $fixtures->getReference(name: 'sourceCategoryEmailing', class: SourceCategory::class));
        $source->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setCreatedAt(createdAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setUpdatedAt(updatedAt: new DateTime(datetime: '2018-03-01 06:00:00'));
        $source->setLink(link: 'https://www.google.fr');
    };
})();
