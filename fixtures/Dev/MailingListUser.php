<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\MailingListUser;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'mailingListWithoutProjectUser1' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListWithoutProject', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userMickael', class: User::class));
    };

    yield 'mailingListWithoutProjectUser2' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListWithoutProject', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userVincent', class: User::class));
    };

    yield 'mailingListFromCovidProjectUser1' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListFromCovidProject', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'mailingListFromCovidProjectUser2' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListFromCovidProject', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user666', class: User::class));
    };

    yield 'longMailingListUser1' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'longMailingListUser2' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
    };

    yield 'longMailingListUser3' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user3', class: User::class));
    };

    yield 'longMailingListUser4' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
    };

    yield 'longMailingListUser5' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
    };

    yield 'longMailingListUser6' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userKiroule', class: User::class));
    };

    yield 'longMailingListUser7' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userMaxime', class: User::class));
    };

    yield 'longMailingListUser8' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userBellenger', class: User::class));
    };

    yield 'longMailingListUser9' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userJean', class: User::class));
    };

    yield 'longMailingListUser10' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userAgui', class: User::class));
    };

    yield 'longMailingListUser11' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userVincent', class: User::class));
    };

    yield 'longMailingListUser12' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userOmar', class: User::class));
    };

    yield 'longMailingListUser13' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userTheo', class: User::class));
    };

    yield 'longMailingListUser14' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userJpec', class: User::class));
    };

    yield 'longMailingListUser15' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userMickael', class: User::class));
    };

    yield 'longMailingListUser16' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userIan', class: User::class));
    };

    yield 'longMailingListUser17' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userMaximeQA', class: User::class));
    };

    yield 'longMailingListUser18' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user18', class: User::class));
    };

    yield 'longMailingListUser19' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user19', class: User::class));
    };

    yield 'longMailingListUser20' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user20', class: User::class));
    };

    yield 'longMailingListUser21' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user21', class: User::class));
    };

    yield 'longMailingListUser22' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user22', class: User::class));
    };

    yield 'longMailingListUser23' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user23', class: User::class));
    };

    yield 'longMailingListUser24' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user24', class: User::class));
    };

    yield 'longMailingListUser25' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user25', class: User::class));
    };

    yield 'longMailingListUser26' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user26', class: User::class));
    };

    yield 'longMailingListUser27' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user27', class: User::class));
    };

    yield 'longMailingListUser28' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user28', class: User::class));
    };

    yield 'longMailingListUser29' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user29', class: User::class));
    };

    yield 'longMailingListUser30' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user30', class: User::class));
    };

    yield 'longMailingListUser31' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user31', class: User::class));
    };

    yield 'longMailingListUser32' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user32', class: User::class));
    };

    yield 'longMailingListUser33' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user33', class: User::class));
    };

    yield 'longMailingListUser34' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user34', class: User::class));
    };

    yield 'longMailingListUser35' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user35', class: User::class));
    };

    yield 'longMailingListUser36' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user36', class: User::class));
    };

    yield 'longMailingListUser37' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user37', class: User::class));
    };

    yield 'longMailingListUser38' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user38', class: User::class));
    };

    yield 'longMailingListUser39' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user39', class: User::class));
    };

    yield 'longMailingListUser40' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user40', class: User::class));
    };

    yield 'longMailingListUser41' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user41', class: User::class));
    };

    yield 'longMailingListUser42' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user42', class: User::class));
    };

    yield 'longMailingListUser43' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user43', class: User::class));
    };

    yield 'longMailingListUser44' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user44', class: User::class));
    };

    yield 'longMailingListUser45' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user45', class: User::class));
    };

    yield 'longMailingListUser46' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user46', class: User::class));
    };

    yield 'longMailingListUser47' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user47', class: User::class));
    };

    yield 'longMailingListUser48' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user48', class: User::class));
    };

    yield 'longMailingListUser49' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user49', class: User::class));
    };

    yield 'longMailingListUser50' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user50', class: User::class));
    };

    yield 'mailingListOrganizationUser1' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListOrganization', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
    };

    yield 'mailingListOrganizationUser2' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListOrganization', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'userSpyl', class: User::class));
    };

    yield 'mailingListAdminUser10' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListAdmin', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user11', class: User::class));
    };

    yield 'mailingListAdminUser11' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListAdmin', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user10', class: User::class));
    };

    yield 'mailingListAdminUser12' => static function (PlatformFixtures $fixtures): Generator {
        $mailingListUser = new MailingListUser();

        yield $mailingListUser;
        $mailingListUser->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListAdmin', class: MailingList::class));
        $mailingListUser->setUser(user: $fixtures->getReference(name: 'user12', class: User::class));
    };
})();
