<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\ContactForm\ContactForm;

return (static function (): Generator {
    yield 'ContactForm1' => static function (PlatformFixtures $fixtures): Generator {
        $contactForm = new ContactForm();

        yield $contactForm;
        $contactForm->setId(id: 'contactForm1');
        $contactForm->setInterlocutor(interlocutor: 'Cap Collectif');
        $contactForm->setEmail(email: 'admin1@email.com');
    };

    yield 'ContactForm2' => static function (PlatformFixtures $fixtures): Generator {
        $contactForm = new ContactForm();

        yield $contactForm;
        $contactForm->setId(id: 'contactForm2');
        $contactForm->setInterlocutor(interlocutor: 'Cap Collectif');
        $contactForm->setEmail(email: 'admin2@email.com');
    };

    yield 'ContactForm3' => static function (PlatformFixtures $fixtures): Generator {
        $contactForm = new ContactForm();

        yield $contactForm;
        $contactForm->setId(id: 'contactForm3');
        $contactForm->setInterlocutor(interlocutor: 'Assistance de Cap Collectif');
        $contactForm->setEmail(email: 'assistance@cap-collectif.com');
    };
})();
