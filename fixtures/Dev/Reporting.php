<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reporting;
use Capco\AppBundle\Entity\Source;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'reporting2' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 2);
        $reporting->setBody(body: 'Je signale');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
        $reporting->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting3' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 3);
        $reporting->setBody(body: 'Je signale');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
        $reporting->setSource(Source: $fixtures->getReference(name: 'source1', class: Source::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting4' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 4);
        $reporting->setBody(body: 'Je signale');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
        $reporting->setOpinionVersion(opinionVersion: $fixtures->getReference(name: 'version1', class: OpinionVersion::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting5' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 5);
        $reporting->setBody(body: 'Je signale');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
        $reporting->setArgument(Argument: $fixtures->getReference(name: 'argument1', class: Argument::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting6' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 6);
        $reporting->setBody(body: 'Je signale');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
        $reporting->setComment(Comment: $fixtures->getReference(name: 'evComment1', class: Comment::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting7' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 7);
        $reporting->setBody(body: 'Argument très nul');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user5', class: User::class));
        $reporting->setDebateArgument(debateArgument: $fixtures->getReference(name: 'debateArgument4', class: DebateArgument::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting8' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 8);
        $reporting->setBody(body: 'Argument très nul');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user6', class: User::class));
        $reporting->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting9' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 9);
        $reporting->setBody(body: 'Argument très nul');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user6', class: User::class));
        $reporting->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    yield 'reporting10' => static function (PlatformFixtures $fixtures): Generator {
        $reporting = new Reporting();

        yield $reporting;
        $reporting->setId(id: 10);
        $reporting->setBody(body: 'Argument très nul');
        $reporting->setReporter(reporter: $fixtures->getReference(name: 'user6', class: User::class));
        $reporting->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
        $reporting->setStatus(status: 2);
        $reporting->setIsArchived(isArchived: false);
        $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
    };

    foreach (range(start: 56, end: 60) as $i) {
        yield 'reporting' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $reporting = new Reporting();

            yield $reporting;
            $reporting->setId(id: $i);
            $reporting->setBody(body: 'Je signale');
            $reporting->setReporter(reporter: $fixtures->getReference(name: 'user100', class: User::class));
            $reporting->setComment(Comment: $fixtures->getReference(name: 'pComment58', class: Comment::class));
            $reporting->setStatus(status: 2);
            $reporting->setIsArchived(isArchived: false);
            $reporting->setCreatedAt(createAt: new DateTime(datetime: '2018-03-01 00:00:00'));
        };
    }
})();
