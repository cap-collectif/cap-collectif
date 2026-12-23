<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;

return (static function (): Generator {
    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal1Comment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposal1Comment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 1, int2: 100), class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: Author::class));
            $proposalComment->setBody(body: $fixtures->faker->text(300));
            $proposalComment->setCreatedAt(value: $fixtures->faker->dateTimeBetween('-2 days', 'now'));
            $proposalComment->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal2Comment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposal2Comment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 101, int2: 200), class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: Author::class));
            $proposalComment->setBody(body: $fixtures->faker->text(300));
            $proposalComment->setCreatedAt(value: $fixtures->faker->dateTimeBetween('-2 days', 'now'));
            $proposalComment->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal3Comment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposal3Comment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 201, int2: 300), class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: Author::class));
            $proposalComment->setBody(body: $fixtures->faker->text(300));
            $proposalComment->setCreatedAt(value: $fixtures->faker->dateTimeBetween('-2 days', 'now'));
            $proposalComment->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal4Comment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposal4Comment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 301, int2: 400), class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: Author::class));
            $proposalComment->setBody(body: $fixtures->faker->text(300));
            $proposalComment->setCreatedAt(value: $fixtures->faker->dateTimeBetween('-2 days', 'now'));
            $proposalComment->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 1000) as $i) {
        yield 'proposal5Comment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposal5Comment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 401, int2: 500), class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'voter' . $i, class: Author::class));
            $proposalComment->setBody(body: $fixtures->faker->text(300));
            $proposalComment->setCreatedAt(value: $fixtures->faker->dateTimeBetween('-2 days', 'now'));
            $proposalComment->setPublishedAt(publishedAt: new DateTime());
        };
    }
})();
