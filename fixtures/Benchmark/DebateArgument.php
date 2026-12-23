<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 200) as $i) {
        yield 'debateArgument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

            yield $debateArgument;
            $debateArgument->setId(id: 'debateArgument' . $i);
            $debateArgument->setType(type: 'AGAINST');
            $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgument->setPublishedAt(publishedAt: $publishedAt);
            $debateArgument->setCreatedAt(createdAt: $publishedAt);
        };
    }

    foreach (range(start: 201, end: 500) as $i) {
        yield 'debateArgument' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $debateArgument = new DebateArgument(debate: $fixtures->getReference(name: 'debateCannabis', class: Debate::class));

            yield $debateArgument;
            $debateArgument->setId(id: 'debateArgument' . $i);
            $debateArgument->setType(type: 'FOR');
            $debateArgument->setAuthor(author: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $debateArgument->setBody(body: 'Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Vestibulum tortor quam, feugiat vitae, ultricies eget, tempor sit amet, ante. Donec eu libero sit amet quam egestas semper. Aenean ultricies mi vitae est. Mauris placerat eleifend leo. Quisque sit amet est et sapien ullamcorper pharetra. Vestibulum erat wisi, condimentum sed, commodo vitae, ornare sit amet, wisi. Aenean fermentum, elit eget tincidunt condimentum, eros ipsum rutrum orci, sagittis tempus lacus enim ac dui. Donec non enim in turpis pulvinar facilisis. Ut felis. Praesent dapibus, neque id cursus faucibus, tortor neque egestas augue, eu vulputate magna eros eu erat. Aliquam erat volutpat. Nam dui mi, tincidunt quis, accumsan porttitor, facilisis luctus, metus.');
            $publishedAt = (new DateTime(datetime: '2020-01-01 00:00:00'))->modify(modifier: "+ {$i} days");
            $debateArgument->setPublishedAt(publishedAt: $publishedAt);
            $debateArgument->setCreatedAt(createdAt: $publishedAt);
        };
    }
})();
