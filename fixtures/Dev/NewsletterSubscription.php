<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\NewsletterSubscription;

return (static function (): Generator {
    foreach (range(start: 1, end: 10) as $i) {
        yield 'NewsSub' . $i => static function (PlatformFixtures $fixtures): Generator {
            $newsletterSubscription = new NewsletterSubscription();

            yield $newsletterSubscription;
            $newsletterSubscription->setEmail(email: $fixtures->faker->email());
            $newsletterSubscription->setIsEnabled(isEnabled: $fixtures->faker->boolean());
        };
    }

    yield 'NewsSub11' => static function (PlatformFixtures $fixtures): Generator {
        $newsletterSubscription = new NewsletterSubscription();

        yield $newsletterSubscription;
        $newsletterSubscription->setEmail(email: 'maxime.auriau@cap-collectif.com');
        $newsletterSubscription->setIsEnabled(isEnabled: true);
    };

    yield 'NewsSub12' => static function (PlatformFixtures $fixtures): Generator {
        $newsletterSubscription = new NewsletterSubscription();

        yield $newsletterSubscription;
        $newsletterSubscription->setEmail(email: 'pierre.bellenger@cap-collectif.com');
        $newsletterSubscription->setIsEnabled(isEnabled: true);
    };
})();
