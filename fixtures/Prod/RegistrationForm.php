<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\RegistrationForm;

return (static function (): Generator {
    yield 'registrationForm' => static function (PlatformFixtures $fixtures): Generator {
        $registrationForm = new RegistrationForm();

        yield $registrationForm;
        $registrationForm->setTopTextDisplayed(topTextDisplayed: false);
        $registrationForm->setBottomTextDisplayed(bottomTextDisplayed: false);
    };
})();
