<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'debateCannabisOpinion1' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'debateCannabisOpinion1');
        $debateOpinion->setType(type: 'FOR');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'userBobMarley', class: User::class));
        $debateOpinion->setTitle(title: 'Je suis pour');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateOpinion->setBody(body: '<p>Légaliser le cannabis, contrairement à ce que beaucoup de personnes pensent, veut dire le contrôler, contrôler sa production, sa qualité mais aussi sa distribution que ce soit pour des objectifs thérapeutiques ou récréatifs. Mais c’est surtout <strong>réduire drastiquement</strong> son trafic et les délits associés. Pour être efficace la légalisation devra être absolument accompagnée par des mesures sociales en faveur des familles qui ne survivent souvent que grâce au trafic de cannabis.</p><p><br></p><iframe class="ql-video" frameborder="0" allowfullscreen="true" src="https://www.youtube.com/embed/FNcLyk7B6xw?showinfo=0"></iframe><p><br></p>');
    };

    yield 'debateCannabisOpinion2' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'debateCannabisOpinion2');
        $debateOpinion->setType(type: 'AGAINST');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'userLaurentAlexandre', class: User::class));
        $debateOpinion->setTitle(title: 'Je suis contre');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));
        $debateOpinion->setBody(body: ' <p>La loi de 1970, qui a rendu illicite le cannabis, reste pertinente, avec la confirmation de la nocivité de cette drogue. La France est, pour sa consommation, au premier rang des 27 états Européens, avec 1 600 000 usagers réguliers et 600 000 usagers quotidiens ou multi-quotidiens.</p><br/><br/> <p>Le cannabis, par son tétrahydrocannabinol (THC), induit une dépendance psychique ainsi qu’une dépendance physique. Les taux de THC des produits en circulation ont été multipliés d’un facteur 3 à 8 en 30 ans, accroissant d’autant sa nocivité ;  300 000 collégiens l’ont déjà expérimenté. Or, plus tôt l’essayer, c’est plus vite l’adopter et plus intensément se détériorer. 20% de ceux qui l’ont expérimenté en <strong>sont devenus dépendants</strong>, alors qu’on ne dispose d’aucun traitement pour les en détacher.</p><br/><br/> <p>Le THC est la seule drogue qui se stocke très durablement dans l’organisme. «Un joint perdure huit jours dans la tête et plein de joints des mois dans le cerveau». Le cannabis n’est pas une drogue douce, c’est une drogue lente !</p>');
    };

    yield 'debateConfinementOpinion1' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'debateConfinementOpinion1');
        $debateOpinion->setType(type: 'FOR');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'user1', class: User::class));
        $debateOpinion->setTitle(title: 'Il faut sauver nos hôpitaux');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));
        $debateOpinion->setBody(body: '<p>Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus</p><p><br></p><ul><li>Morbi in sem quis dui placerat ornare. Pellentesque odio nisi, euismod in, pharetra a, ultricies in, diam. Sed arcu. Cras consequat.</li><li>Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.</li><li>Phasellus ultrices nulla quis nibh. Quisque a lectus. Donec consectetuer ligula vulputate sem tristique cursus. Nam nulla quam, gravida non, commodo a, sodales sit amet, nisi.</li><li>Pellentesque fermentum dolor. Aliquam quam lectus, facilisis auctor, ultrices ut, elementum vulputate, nunc.</li></ul><iframe class="ql-video" frameborder="0" allowfullscreen="true" src="https://www.youtube.com/embed/FNcLyk7B6xw?showinfo=0"></iframe><p><br></p>');
    };

    yield 'debateConfinementOpinion2' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'debateConfinementOpinion2');
        $debateOpinion->setType(type: 'AGAINST');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'user2', class: User::class));
        $debateOpinion->setTitle(title: 'Je suis contre');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateConfinement', class: Debate::class));
        $debateOpinion->setBody(body: ' <h1>HTML Ipsum Presents</h1> <p><strong>Pellentesque habitant morbi tristique</strong> senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. <em>Aenean ultricies mi vitae est.</em> Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, <code>commodo vitae</code>, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. <a href="#">Donec non enim</a> in turpis pulvinar facilisis. Ut felis.</p> <h2>Header Level 2</h2> <ol> <li>Lorem ipsum dolor sit amet, consectetuer adipiscing elit.</li> <li>Aliquam tincidunt mauris eu risus.</li> </ol> <blockquote><p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus magna. Cras in mi at felis aliquet congue. Ut a est eget ligula molestie gravida. Curabitur massa. Donec eleifend, libero at sagittis mollis, tellus est malesuada tellus, at luctus turpis elit sit amet quam. Vivamus pretium ornare est.</p></blockquote> <h3>Header Level 3</h3> <ul> <li>Lorem ipsum dolor sit amet, consectetuer adipiscing elit.</li> <li>Aliquam tincidunt mauris eu risus.</li> </ul> ');
    };

    yield 'doEmailingFor' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'doEmailingFor');
        $debateOpinion->setType(type: 'FOR');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $debateOpinion->setTitle(title: 'Les emailings sont importants !');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateOpinion->setBody(body: 'C\'est important !');
    };

    yield 'doEmailingAgainst' => static function (PlatformFixtures $fixtures): Generator {
        $debateOpinion = new DebateOpinion();

        yield $debateOpinion;
        $debateOpinion->setId(id: 'doEmailingAgainst');
        $debateOpinion->setType(type: 'AGAINST');
        $debateOpinion->setAuthor(author: $fixtures->getReference(name: 'emailingUser9', class: User::class));
        $debateOpinion->setTitle(title: 'Les emailings sont relous !');
        $debateOpinion->setDebate(debate: $fixtures->getReference(name: 'debateEmailing', class: Debate::class));
        $debateOpinion->setBody(body: 'C\'est relou !');
    };
})();
