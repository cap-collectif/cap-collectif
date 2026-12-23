<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ContactForm\ContactForm;

return (static function (): Generator {
    yield 'ContactForm1' => static function (PlatformFixtures $fixtures): Generator {
        $contactForm = new ContactForm();

        yield $contactForm;
        $contactForm->setInterlocutor(interlocutor: 'Assistance de Cap Collectif');
        $contactForm->setEmail(email: 'assistance@cap-collectif.com');
    };
})();
