<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\CustomCodeVersion;

return (static function (): Generator {
    yield 'customCodeVersionMembersInitial' => static function (PlatformFixtures $fixtures): Generator {
        $customCodeVersion = new CustomCodeVersion();

        yield $customCodeVersion;
        $customCodeVersion->setId(id: 'customCodeVersionMembersInitial');
        $customCodeVersion->setKeyname(keyname: 'members.customcode');
        $customCodeVersion->setTitle(title: 'Version initiale membres');
        $customCodeVersion->setAuthorName(authorName: 'System');
        $customCodeVersion->setDescription(description: 'Fixture initiale membres');
        $customCodeVersion->setReferenceUrl(referenceUrl: null);
        $customCodeVersion->setContent(content: '<style>.api-members-v1{color:#123456}</style>');
        $customCodeVersion->setContentHash(contentHash: 'a8fb43996797a549edf250a6c5da3f6a71a01b059b3294b0ffccda8260cf2f5e');
        $customCodeVersion->setPreviousContentHash(previousContentHash: null);
        $customCodeVersion->setType(type: 'INITIAL');
        $customCodeVersion->setRestoredFromVersion(restoredFromVersion: null);
        $customCodeVersion->setCreatedByUserId(createdByUserId: null);
        $customCodeVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2030-01-01 10:00:00')));
    };

    yield 'customCodeVersionMembersCurrent' => static function (PlatformFixtures $fixtures): Generator {
        $customCodeVersion = new CustomCodeVersion();

        yield $customCodeVersion;
        $customCodeVersion->setId(id: 'customCodeVersionMembersCurrent');
        $customCodeVersion->setKeyname(keyname: 'members.customcode');
        $customCodeVersion->setTitle(title: 'Version courante membres');
        $customCodeVersion->setAuthorName(authorName: 'Cap Collectif');
        $customCodeVersion->setDescription(description: 'Fixture version courante membres');
        $customCodeVersion->setReferenceUrl(referenceUrl: 'https://example.com/custom-code/members-current');
        $customCodeVersion->setContent(content: '<style>.api-members-v2{color:#abcdef}</style>');
        $customCodeVersion->setContentHash(contentHash: '80baa053af7bd02fd0c0cf23b548f1f00a2fa5ec4beae1dbec53a1f05c48b04b');
        $customCodeVersion->setPreviousContentHash(previousContentHash: 'a8fb43996797a549edf250a6c5da3f6a71a01b059b3294b0ffccda8260cf2f5e');
        $customCodeVersion->setType(type: 'COMMIT');
        $customCodeVersion->setRestoredFromVersion(restoredFromVersion: null);
        $customCodeVersion->setCreatedByUserId(createdByUserId: null);
        $customCodeVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2030-01-02 10:00:00')));
    };

    yield 'customCodeVersionContactInitial' => static function (PlatformFixtures $fixtures): Generator {
        $customCodeVersion = new CustomCodeVersion();

        yield $customCodeVersion;
        $customCodeVersion->setId(id: 'customCodeVersionContactInitial');
        $customCodeVersion->setKeyname(keyname: 'contact.customcode');
        $customCodeVersion->setTitle(title: 'Version initiale contact');
        $customCodeVersion->setAuthorName(authorName: 'System');
        $customCodeVersion->setDescription(description: 'Fixture initiale contact');
        $customCodeVersion->setReferenceUrl(referenceUrl: null);
        $customCodeVersion->setContent(content: '<script>window.__api_contact_v1 = true;</script>');
        $customCodeVersion->setContentHash(contentHash: '9a8c2014c4b9cacce26cdca40e8fd04aa3b6395f2c6a44b64e30fb8ffc6c11f0');
        $customCodeVersion->setPreviousContentHash(previousContentHash: null);
        $customCodeVersion->setType(type: 'INITIAL');
        $customCodeVersion->setRestoredFromVersion(restoredFromVersion: null);
        $customCodeVersion->setCreatedByUserId(createdByUserId: null);
        $customCodeVersion->setCreatedAt(createdAt: (new DateTime(datetime: '2030-01-01 11:00:00')));
    };
})();
