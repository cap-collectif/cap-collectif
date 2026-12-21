<?php

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;

return RectorConfig::configure()
    ->withCache(
        cacheDirectory: __DIR__ . '/var/cache/rector',
        cacheClass: FileCacheStorage::class
    )
    ->withPaths(paths: [
        'src',
        'tests',
        'spec',
        '.castor',
        'scripts/qa',
    ])
    ->withSkip(skip: [
        'src/Capco/AppBundle/GraphQL/__generated__',
        ClassPropertyAssignToConstructorPromotionRector::class => [
            'src/Capco/AppBundle/Entity/ProposalSupervisor.php',
            'src/Capco/AppBundle/Entity/ProposalDecisionMaker.php',
            'src/Capco/AppBundle/Entity/Steps/DebateStep.php',
        ],
        ReadOnlyPropertyRector::class => [
            'src/Capco/AppBundle/Twig/MediaExtension.php',
            'src/Capco/AppBundle/GraphQL/Resolver/Media/MediaUrlResolver.php',
            'src/Capco/AppBundle/Mailer/Message/MessageRecipient.php',
            'src/Capco/UserBundle/Facebook/FacebookResourceOwner.php',
            'src/Capco/UserBundle/Security/Http/Logout/Handler/SAMLLogoutHandler.php',
            'src/Capco/UserBundle/Authenticator/SimplePreAuthenticator.php',
        ],
        ArrayToFirstClassCallableRector::class => [
            'src/Capco/AppBundle/Sluggable/SluggableListener.php',
        ],
        RemoveExtraParametersRector::class => [
            'spec/Capco/AppBundle/GraphQL/Resolver/GlobalIdResolverSpec.php',
        ],
    ])
    ->withPhpSets(php83: true)
;
