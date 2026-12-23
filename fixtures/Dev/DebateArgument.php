<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateArgument1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument1');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: User::class));
        $debateArgument->setBody(body: 'Malgré son coût élevé (plus de 12% de l’activité policière et des douanes sont consacrés à l’usage des drogues), la politique de répression est un échec. Selon l’Observatoire français des drogues et des toxicomanies (OFDT), on estime à 4 millions le nombre d’usagers, dont 1,2 million d’usagers sur une base mensuelle et 550 000 sur une base quotidienne.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:00:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument2');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
        $debateArgument->setBody(body: 'Les partisans de la légalisation estiment que le cannabis n’est pas plus nocif que le tabac ou l’alcool et doit être encadré de la même manière. Il pose un problème d’addiction qu’on peut contrer plus aisément en encadrant sa consommation.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:01:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument3' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument3');
        $debateArgument->setIpAddress(ipAddress: '179.148.86.50');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userAgui', class: User::class));
        $debateArgument->setBody(body: 'La politique répressive a échoué. Légaliser le cannabis mettrait fin à la violence engendrée par son trafic et assécherait les économies souterraines. Cela permettrait de sortir de nombreux adolescents des réseaux criminels.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:02:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument4' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument4');
        $debateArgument->setIpAddress(ipAddress: '149.72.26.181');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userVincent', class: User::class));
        $debateArgument->setBody(body: 'Selon Pierre Kopp, la légalisation ramènerait « probablement entre 1 et 2 milliards d’euros par an à l’Etat », sous forme de taxes. Cet argent pourrait servir à financer des programmes de prévention et de lutte contre les drogues de toute nature. Le club Terra Nova avait de son côté estimé à 3 milliards d’euros le coût de la répression du cannabis pour la collectivité.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:03:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument5' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument5');
        $debateArgument->setIpAddress(ipAddress: '63.221.86.226');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userJpec', class: User::class));
        $debateArgument->setBody(body: 'Les criminels ne sont pas fixés sur un produit mais sur l’argent. Si on légalise le cannabis, ils se reporteront vers des drogues dures (cocaïne et autres drogues de synthèse).');
        $createdAt = new DateTime(datetime: '2020-10-23 09:04:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
        $debateArgument->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
    };

    yield 'debateArgument6' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument6');
        $debateArgument->setIpAddress(ipAddress: '240.35.158.144');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userMaximeQA', class: User::class));
        $debateArgument->setBody(body: 'Le nombre de consommateurs de cannabis aux Pays-Bas n’a pas décru depuis la dépénalisation en 1976 et ce pays est devenu une plaque tournante du trafic en Europe. Idem en Espagne, qui a fait machine arrière.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:05:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument7' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument7');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userIan', class: User::class));
        $debateArgument->setBody(body: 'Si le cannabis était légalisé, il serait vendu par le circuit officiel qui en contrôlerait la quantité et limiterait la teneur de THC pour réduire les accidents. Il serait alors peu attrayant pour la majorité des utilisateurs en recherche de sensations, voire de défonce. Ainsi, comme avant, les trafiquants proposeraient un produit plus fortement dosé et moins cher n’ayant plus le coût des compromissions et des risques actuels.');
        $createdAt = new DateTime(datetime: '2020-10-23 09:06:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateConfinement1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateConfinement1');
        $debateArgument->setIpAddress(ipAddress: '40.77.160.19');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userTheo', class: User::class));
        $debateArgument->setBody(body: 'Je suis bien chez moi');
        $createdAt = new DateTime(datetime: '2020-01-01 00:00:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
    };

    yield 'debateArgument8' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument8');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'userNotConfirmedWithContributions', class: User::class));
        $debateArgument->setBody(body: 'Je réfléchis encore');
        $debateArgument->setCreatedAt(createdAt: new DateTime(datetime: '2020-10-23 09:07:00'));
    };

    yield 'debateArgument9' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument9');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user42', class: User::class));
        $debateArgument->setIpAddress(ipAddress: '42.42.42.42');
        $debateArgument->setBody(body: 'Vous etes le 1.000.000e visiteur du site ! cliquez ici pour recevoir 1000€ ===> www.pigeon.com');
        $createdAt = new DateTime(datetime: '2020-10-23 09:08:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
        $debateArgument->setTrashedStatus(status: 'invisible');
        $debateArgument->setTrashedAt(trashedAt: new DateTime(datetime: '2020-10-23 10:08:00'));
        $debateArgument->setTrashedReason(trashedReason: 'spam');
    };

    yield 'debateArgument10' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateArgument10');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user43', class: User::class));
        $debateArgument->setIpAddress(ipAddress: '43.43.43.43');
        $debateArgument->setBody(body: 'Un contenu digne de la corbeille');
        $createdAt = new DateTime(datetime: '2020-10-23 09:09:00');
        $debateArgument->setCreatedAt(createdAt: $createdAt);
        $debateArgument->setPublishedAt(publishedAt: $createdAt);
        $debateArgument->setTrashedStatus(status: 'visible');
        $debateArgument->setTrashedAt(trashedAt: new DateTime(datetime: '2020-10-23 10:09:00'));
        $debateArgument->setTrashedReason(trashedReason: 'spam');
    };

    foreach (range(start: 6, end: 200) as $i) {
        yield 'debateConfinement' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));

            yield $debateArgument;
            $debateArgument->setId(id: 'debateConfinement' . $i);
            $debateArgument->setType(type: 'AGAINST');
            $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgument->setPublishedAt(publishedAt: $publishedAt);
            $debateArgument->setCreatedAt(createdAt: $publishedAt);
        };
    }

    yield 'debateWysiwyg1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateWysiwyg', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateWysiwyg1');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user42', class: User::class));
        $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
        $publishedAt = new DateTime(datetime: '2020-10-23 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateWysiwyg2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateWysiwyg', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateWysiwyg2');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user43', class: User::class));
        $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
        $publishedAt = new DateTime(datetime: '2020-10-23 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateProjectAdmin1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateProjectAdmin', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateProjectAdmin1');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user42', class: User::class));
        $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
        $publishedAt = new DateTime(datetime: '2020-10-23 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'debateProjectAdmin2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateProjectAdmin', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'debateProjectAdmin2');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user43', class: User::class));
        $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
        $publishedAt = new DateTime(datetime: '2020-10-23 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'daEmailingFor' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'daEmailingFor');
        $debateArgument->setType(type: 'FOR');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'emailingUser10', class: User::class));
        $debateArgument->setBody(body: 'Moi j\'aime bien être informé');
        $publishedAt = new DateTime(datetime: '2025-08-05 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };

    yield 'daEmailingAgainst' => static function (PlatformFixtures $fixtures): Generator {
        $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));

        yield $debateArgument;
        $debateArgument->setId(id: 'daEmailingAgainst');
        $debateArgument->setType(type: 'AGAINST');
        $debateArgument->setAuthor(author: $fixtures->getReference(name: 'emailingUser8', class: User::class));
        $debateArgument->setBody(body: 'Laissez-moi tranquille');
        $publishedAt = new DateTime(datetime: '2025-08-05 09:09:00');
        $debateArgument->setPublishedAt(publishedAt: $publishedAt);
        $debateArgument->setCreatedAt(createdAt: $publishedAt);
    };
})();
