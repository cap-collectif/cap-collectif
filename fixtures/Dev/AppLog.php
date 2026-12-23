<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AppLog;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'log1' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logShow');
        $appLog->setUser(user: $fixtures->getReference(name: 'user1', class: User::class));
        $appLog->setActionType(actionType: 'SHOW');
        $appLog->setDescription(description: 'Page Liste des utilisateurs');
        $appLog->setIp(ip: '127.0.0.1');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-01-01 00:00:00')));
    };

    yield 'log2' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logCreate');
        $appLog->setUser(user: $fixtures->getReference(name: 'user2', class: User::class));
        $appLog->setActionType(actionType: 'CREATE');
        $appLog->setDescription(description: 'Formulaire de questionnaire du projet Je suis un projet');
        $appLog->setIp(ip: '127.0.0.1');
        $appLog->setEntityType(entityType: Questionnaire::class);
        $appLog->setEntityId(entityId: 'qAvecDesConditionsRequises');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-06-01 15:32:18')));
    };

    yield 'log3' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logEdit');
        $appLog->setUser(user: $fixtures->getReference(name: 'user3', class: User::class));
        $appLog->setActionType(actionType: 'EDIT');
        $appLog->setDescription(description: 'Formulaire de questionnaire du projet Je suis un projet');
        $appLog->setIp(ip: '127.0.0.1');
        $appLog->setEntityType(entityType: Questionnaire::class);
        $appLog->setEntityId(entityId: 'qAvecDesConditionsRequises');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-06-01 18:35:00')));
    };

    yield 'log4' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logDelete');
        $appLog->setUser(user: $fixtures->getReference(name: 'user4', class: User::class));
        $appLog->setActionType(actionType: 'DELETE');
        $appLog->setDescription(description: 'l\'étape Collecte des questions chez youpie du projet Questions/Responses');
        $appLog->setIp(ip: '127.0.0.1');
        $appLog->setEntityType(entityType: CollectStep::class);
        $appLog->setEntityId(entityId: 'project21');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-07-01 12:02:00')));
    };

    yield 'log5' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logExport');
        $appLog->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $appLog->setActionType(actionType: 'EXPORT');
        $appLog->setDescription(description: 'les données des utilisateurs');
        $appLog->setIp(ip: '127.0.0.1');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-07-01 11:59:00')));
    };

    yield 'log6' => static function (PlatformFixtures $fixtures): Generator {
        $appLog = new AppLog();

        yield $appLog;
        $appLog->setId(id: 'logOrganizationMember');
        $appLog->setUser(user: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $appLog->setActionType(actionType: 'EXPORT');
        $appLog->setDescription(description: 'les données des utilisateurs');
        $appLog->setIp(ip: '127.0.0.2');
        $appLog->setCreatedAt(createdAt: (new DateTime(datetime: '2025-07-01 11:59:00')));
    };
})();
