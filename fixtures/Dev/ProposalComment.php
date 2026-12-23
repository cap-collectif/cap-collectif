<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalComment;

return (static function (): Generator {
    foreach (range(start: 1, end: 4) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationToken(token: 'proposalCommentToken' . $i);
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    yield 'proposalComment5' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalComment5');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $proposalComment->setParent(parent: $fixtures->getReference(name: 'proposalComment1', class: ProposalComment::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user3', class: Author::class));
        $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    yield 'proposalComment6' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalComment6');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $proposalComment->setAuthorName(authorName: 'Marie Lopez');
        $proposalComment->setAuthorEmail(authorEmail: 'enjoyphoenix@gmail.com');
        $proposalComment->setAuthorIp(authorIp: '192.168.1.1');
        $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2018-03-03 00:00:00'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2018-03-03 00:00:00'));
        $proposalComment->setUpdatedAt(value: new DateTime(datetime: '2018-03-03 00:00:00'));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    foreach (range(start: 7, end: 20) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 21, end: 27) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal27', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user4', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 28, end: 32) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal28', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 33, end: 36) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal31', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 37, end: 42) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal32', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 43, end: 49) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal35', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user3', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 50, end: 55) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal36', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 56, end: 60) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal37', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user4', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 61, end: 70) as $i) {
        yield 'proposalComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'proposalComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'question1', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
            $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    yield 'proposalComment71' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalComment71');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal37', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
        $proposalComment->setBody(body: 'I\'m visible comment for saitama, don\'t mind me, it\'s ok.');
        $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2017-02-01'))->modify(modifier: '+ 71 minutes'));
        $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: '+ 71 minutes'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01'))->modify(modifier: '+ 71 minutes'));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    foreach (range(start: 1, end: 50) as $i) {
        yield 'trashedVisibleComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'trashedComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
            $proposalComment->setBody(body: 'Insultes');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2018-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2018-02-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setTrashedReason(trashedReason: 'Contenu inadmissible');
            $proposalComment->setTrashedStatus(status: 'visible');
            $proposalComment->setTrashedAt(trashedAt: (new DateTime(datetime: '2019-01-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    foreach (range(start: 51, end: 70) as $i) {
        yield 'trashedInvisibleComment' . $i => static function (PlatformFixtures $fixtures) use ($i): Generator {
            $proposalComment = new ProposalComment();

            yield $proposalComment;
            $proposalComment->setId(id: 'trashedComment' . $i);
            $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
            $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user2', class: Author::class));
            $proposalComment->setBody(body: 'Insultes invisibles');
            $proposalComment->setPublishedAt(publishedAt: (new DateTime(datetime: '2018-06-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setCreatedAt(value: (new DateTime(datetime: '2018-06-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2018-06-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setTrashedReason(trashedReason: 'Contenu inadmissible');
            $proposalComment->setTrashedAt(trashedAt: (new DateTime(datetime: '2019-06-01'))->modify(modifier: "+ {$i} minutes"));
            $proposalComment->setTrashedStatus(status: 'invisible');
            $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        };
    }

    yield 'proposalComment72' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalComment72');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal14', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user5', class: Author::class));
        $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    yield 'proposalCommentProjectAdmin' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalCommentProjectAdmin');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposalProjectWithOwner', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user1', class: Author::class));
        $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
    };

    yield 'proposalCommentConfirmationToken' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'proposalCommentConfirmationToken');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposal14', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'user6', class: Author::class));
        $proposalComment->setBody(body: 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. In in elit eget dui bibendum luctus euismod sit amet odio. Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas. Aliquam erat volutpat. Nulla mollis aliquam faucibus. Nullam pharetra mattis lacus. In vitae ex nisl. Integer faucibus, purus vitae egestas gravida, ante nisi semper magna, nec interdum est orci at purus.');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2016-02-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2017-02-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'PENDING');
        $proposalComment->setConfirmationToken(confirmationToken: 'randomToken');
    };

    yield 'pcEmailing1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'pcEmailing1');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote1', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'emailingUser19', class: Author::class));
        $proposalComment->setBody(body: 'Je suis d\'accord avec moi-même');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2025-08-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2025-08-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'PENDING');
        $proposalComment->setConfirmationToken(confirmationToken: 'fake_token_emailing_1');
    };

    yield 'pcEmailing2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalComment = new ProposalComment();

        yield $proposalComment;
        $proposalComment->setId(id: 'pcEmailing2');
        $proposalComment->setProposal(proposal: $fixtures->getReference(name: 'proposalEmailingCollectVote1', class: Proposal::class));
        $proposalComment->setAuthor(author: $fixtures->getReference(name: 'emailingUser19', class: Author::class));
        $proposalComment->setBody(body: 'Passionnant');
        $proposalComment->setCreatedAt(value: new DateTime(datetime: '2025-08-01'));
        $proposalComment->setPublishedAt(publishedAt: new DateTime(datetime: '2025-08-01'));
        $proposalComment->setUpdatedAt(value: (new DateTime(datetime: '2025-08-01')));
        $proposalComment->setModerationStatus(moderationStatus: 'APPROVED');
        $proposalComment->setConfirmationToken(confirmationToken: 'fake_token_emailing_2');
    };
})();
