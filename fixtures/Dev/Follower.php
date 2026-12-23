<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\Proposal;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'follower1' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 50 days'));
        $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
    };

    yield 'follower2' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 48 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower4' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 46 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower5' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 44 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower7' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user6', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 42 days'));
        $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
    };

    yield 'follower9' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user7', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 40 days'));
        $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
    };

    yield 'follower11' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user8', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 38 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower12' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user9', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 36 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower13' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 34 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower15' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 33 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower16' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 32 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower17' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 31 days'));
        $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
    };

    yield 'follower18' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user6', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 30 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower19' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user7', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 29 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower20' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user8', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 28 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower21' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user9', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 27 days'));
        $follower->setNotifiedOf(notifiedOf: 'ESSENTIAL');
    };

    yield 'follower22' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 26 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower23' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 25 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    foreach (range(start: 24, end: 80) as $i) {
        yield 'follower' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $follower->setUser(user: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: "+ {$i} days"));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    yield 'follower201' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 23 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower213' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal10', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 22 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower214' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal10', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 21 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower215' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal8', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 20 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower217' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal8', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 19 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower219' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposal9', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 18 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower220' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion6', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 17 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower221' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion6', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 16 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower222' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion6', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 15 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower223' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion6', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user12', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 14 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower224' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion7', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 13 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower225' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion7', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 12 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower226' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion7', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 11 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    yield 'follower227' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion8', class: Opinion::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 10 days'));
        $follower->setNotifiedOf(notifiedOf: 'MINIMAL');
    };

    foreach (range(start: 28, end: 60) as $i) {
        yield 'follower2' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion6', class: Opinion::class));
            $follower->setUser(user: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2019-06-01'))->modify(modifier: "- {$i} days"));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    foreach (range(start: 68, end: 79) as $i) {
        yield 'follower2' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion69', class: Opinion::class));
            $follower->setUser(user: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 8 days'));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    foreach (range(start: 80, end: 85) as $i) {
        yield 'follower2' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $follower = new Follower();

            yield $follower;
            $follower->setOpinion(opinion: $fixtures->getReference(name: 'opinion' . ($i - 6), class: Opinion::class));
            $follower->setUser(user: $fixtures->getReference(name: 'user' . $i, class: User::class));
            $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2018-01-01'))->modify(modifier: '- 7 days'));
            $follower->setNotifiedOf(notifiedOf: 'ALL');
        };
    }

    yield 'follower290' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'propositionAvecDesRs', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower291' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposalByFranceConnectUser', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower292' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'propositionAvecDesRs', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower293' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setProposal(proposal: $fixtures->getReference(name: 'proposalByFranceConnectUser', class: Proposal::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower294' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setGlobalDistrict(globalDistrict: $fixtures->getReference(name: 'globalDistrict7', class: GlobalDistrict::class));
        $follower->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower295' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setGlobalDistrict(globalDistrict: $fixtures->getReference(name: 'globalDistrict6', class: GlobalDistrict::class));
        $follower->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower296' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setGlobalDistrict(globalDistrict: $fixtures->getReference(name: 'globalDistrict7', class: GlobalDistrict::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };

    yield 'follower297' => static function (PlatformFixtures $fixtures): Generator {
        $follower = new Follower();

        yield $follower;
        $follower->setGlobalDistrict(globalDistrict: $fixtures->getReference(name: 'globalDistrict6', class: GlobalDistrict::class));
        $follower->setUser(user: $fixtures->getReference(name: 'user5', class: User::class));
        $follower->setFollowedAt(followedAt: (new DateTime(datetime: '2022-01-01'))->modify(modifier: '- 7 days'));
        $follower->setNotifiedOf(notifiedOf: 'ALL');
    };
})();
