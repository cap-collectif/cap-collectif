<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EventReview;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'eventReview1' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent15');
        $eventReview->setStatus(status: 'awaiting');
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-01-14')));
    };

    yield 'eventReview2' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent16');
        $eventReview->setStatus(status: 'approved');
        $eventReview->setReviewer(reviewer: $fixtures->getReference(name: 'user4', class: User::class));
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-04-14')));
    };

    yield 'eventReview3' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent17');
        $eventReview->setStatus(status: 'refused');
        $eventReview->setReviewer(reviewer: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $eventReview->setRefusedReason(refusedReason: 'spam');
        $eventReview->setComment(comment: 'This is a spam');
    };

    yield 'eventReview4' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent18');
        $eventReview->setStatus(status: 'approved');
        $eventReview->setReviewer(reviewer: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
    };

    yield 'eventReview5' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent19');
        $eventReview->setStatus(status: 'refused');
        $eventReview->setReviewer(reviewer: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $eventReview->setRefusedReason(refusedReason: 'spam');
        $eventReview->setComment(comment: 'This is a spam');
    };

    yield 'eventReview6' => static function (PlatformFixtures $fixtures): Generator {
        $eventReview = new EventReview();

        yield $eventReview;
        $eventReview->setId(id: 'reviewEvent20');
        $eventReview->setStatus(status: 'refused');
        $eventReview->setReviewer(reviewer: $fixtures->getReference(name: 'userMaxime', class: User::class));
        $eventReview->setCreatedAt(createdAt: (new DateTime(datetime: '2015-06-14')));
        $eventReview->setRefusedReason(refusedReason: 'spam');
    };
})();
