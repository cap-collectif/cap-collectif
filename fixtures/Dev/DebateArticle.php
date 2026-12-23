<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArticle;

return (static function (): Generator {
    yield 'canabisArticleBfm' => static function (PlatformFixtures $fixtures): Generator {
        $debateArticle = new DebateArticle();

        yield $debateArticle;
        $debateArticle->setId(id: 'canabisArticleBfm');
        $debateArticle->setTitle(title: 'Que pèse vraiment le marché du cannabis en France ?');
        $debateArticle->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateArticle->setOrigin(origin: 'BFM TV');
        $debateArticle->setDescription(description: 'Alors que le débat sur la légalisation du cannabis fait son retour, une étude du' . "\n" . 'média spécialisé Newsweed estime que le marché noir du stupéfiant le plus consommé' . "\n" . 'de France serait bien plus important que ce qu\'on estimait.' . "\n" . '');
        $debateArticle->setUrl(url: 'https://www.bfmtv.com/economie/estime-a-3-2-milliards-d-euros-en-france-le-marche-du-cannabis-serait-bien-plus-gros-que-ce-qu-on-pensait_AN-202010200002.html');
        $debateArticle->setCoverUrl(coverUrl: 'https://www.royalqueenseeds.fr/modules/prestablog/themes/royalqueenseeds/up-img/74.jpg');
        $debateArticle->setCreatedAt(createdAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setCrawledAt(crawledAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setUpdatedAt(updatedAt: (new DateTime(datetime: '2020-10-01')));
    };

    yield 'canabisArticleOuestFrance1' => static function (PlatformFixtures $fixtures): Generator {
        $debateArticle = new DebateArticle();

        yield $debateArticle;
        $debateArticle->setId(id: 'canabisArticleOuestFrance1');
        $debateArticle->setTitle(title: 'Cannabis thérapeutique : des médicaments sous forme d’huiles, gélules et fleurs séchées expérimentés');
        $debateArticle->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateArticle->setOrigin(origin: 'Ouest France');
        $debateArticle->setDescription(description: 'Les futurs médicaments à base de cannabis, seront utilisés' . "\n" . 'dans le cadre d’une expérimentation à partir de l’année prochaine, en France.' . "\n" . '');
        $debateArticle->setUrl(url: 'https://www.ouest-france.fr/societe/cannabis/cannabis-therapeutique-le-cahier-des-charges-des-futurs-medicaments-publie-7020873');
        $debateArticle->setCoverUrl(coverUrl: 'https://media.ouest-france.fr/v1/pictures/MjAyMDEwOWJjYjQyNmYxMDc3ZDlmZmQ0MDlhMzY3MDk4MGI5Y2U?width=1260&focuspoint=50%2C25&cropresize=1&client_id=bpeditorial&sign=8435fcd4c3a6b0678e792827aedeb9f7447a2ee1c7ba8dc1c8944674643dda1f');
        $debateArticle->setCreatedAt(createdAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setCrawledAt(crawledAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setUpdatedAt(updatedAt: (new DateTime(datetime: '2020-10-01')));
    };

    yield 'canabisArticleOuestFrance2' => static function (PlatformFixtures $fixtures): Generator {
        $debateArticle = new DebateArticle();

        yield $debateArticle;
        $debateArticle->setId(id: 'canabisArticleOuestFrance2');
        $debateArticle->setTitle(title: 'Cannabis thérapeutique. Les premières expérimentations autorisées par décret');
        $debateArticle->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateArticle->setOrigin(origin: 'Ouest France');
        $debateArticle->setDescription(description: 'Un décret publié ce vendredi autorise les premières expérimentations du cannabis' . "\n" . 'thérapeutique. Elles concerneront 3 000 patients avec des médicaments qui se' . "\n" . 'présenteront sous forme d’huiles.' . "\n" . '');
        $debateArticle->setUrl(url: 'https://www.ouest-france.fr/societe/cannabis/cannabis-therapeutique-les-premieres-experimentations-autorisees-par-decret-7007774');
        $debateArticle->setCoverUrl(coverUrl: 'https://media.ouest-france.fr/v1/pictures/MjAyMDEwODBiNzFjMTIwZDFmMTEyMTBhZjY2NTJlNzVjMGM2MDk?width=1260&focuspoint=50%2C25&cropresize=1&client_id=bpeditorial&sign=1c59c4f45f057ef4aca074a7f52c1a7368ab4dd34705f990db7b2bca452d1aa5');
        $debateArticle->setCreatedAt(createdAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setCrawledAt(crawledAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setPublishedAt(publishedAt: (new DateTime(datetime: '2020-10-01')));
        $debateArticle->setUpdatedAt(updatedAt: (new DateTime(datetime: '2020-10-01')));
    };
})();
