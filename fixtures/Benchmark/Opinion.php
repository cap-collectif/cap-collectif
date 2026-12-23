<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 220) as $i) {
        yield 'opinion' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $opinion = new Opinion();

            yield $opinion;
            $opinion->setId(id: 'opinion' . $i);
            $opinion->setConsultation(consultation: $fixtures->getReference(name: 'typeDefault', class: Consultation::class));
            $opinion->setTitle(title: 'Opinion ' . $i);
            $opinion->setSlug(slug: 'opinion-' . $i);
            $opinion->setBody(body: $fixtures->faker->text(400));
            $opinion->setPublishedAt(publishedAt: $fixtures->faker->dateTime());
            $opinion->setAuthor(author: $fixtures->getReference(name: 'user' . $fixtures->faker->numberBetween(int1: 1, int2: 100), class: User::class));
            $opinion->setOpinionType(OpinionType: $fixtures->getReference(name: 'opinionType1', class: OpinionType::class));
        };
    }
})();
