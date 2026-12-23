<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    foreach (range(start: 1, end: 500) as $i) {
        yield 'followerProposal1' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setId(id: 'followerProposal1' . $i);
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 1, int2: 100), class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'followerProposal2' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setId(id: 'followerProposal2' . $i);
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 101, int2: 200), class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
            $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'followerProposal3' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setId(id: 'followerProposal3' . $i);
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 201, int2: 300), class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
            $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'followerProposal4' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setId(id: 'followerProposal4' . $i);
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 301, int2: 400), class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    foreach (range(start: 1, end: 500) as $i) {
        yield 'followerProposal5' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setId(id: 'followerProposal5' . $i);
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal' . $fixtures->faker->numberBetween(int1: 401, int2: 500), class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'voter' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: $fixtures->faker->dateTimeBetween('-50 days', 'now'));
            $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
        };
    }
})();
