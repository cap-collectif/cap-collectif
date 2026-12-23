<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposal1votes' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('10000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 400) as $i) {
        yield 'proposal2votes' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('20000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 100) as $i) {
        yield 'proposal3votes' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('30000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 200) as $i) {
        yield 'proposal4votes' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('40000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal4', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 200) as $i) {
        yield 'proposal5votes' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('50000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal5', class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposalVotesRandom1' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('60000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 6, int2: 100), class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposalVotesRandom2' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('70000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 101, int2: 200), class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposalVotesRandom3' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('80000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 201, int2: 300), class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposalVotesRandom4' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('90000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 301, int2: 400), class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'proposalVotesRandom5' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalCollectVote = new ProposalCollectVote();

            yield $proposalCollectVote;
            $proposalCollectVote->setId(id: (int) ('100000' . $i));
            $proposalCollectVote->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 401, int2: 500), class: Proposal::class));
            $proposalCollectVote->setCollectStep(collectStep: $fixtures->getReference(name: 'collectstep1', class: CollectStep::class));
            $proposalCollectVote->setUser(author: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $proposalCollectVote->setPublishedAt(publishedAt: new DateTime());
        };
    }
})();
