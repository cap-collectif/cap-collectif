<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\EmailingCampaign;
use Capco\AppBundle\Entity\Group;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\MailingList;
use Capco\AppBundle\Entity\Project;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'CampaignToRemindToConfirm' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToRemindToConfirm');
        $emailingCampaign->setName(name: 'Campagne pour rappeler aux utilisateurs de confirmer');
        $emailingCampaign->setSenderEmail(senderEmail: 'dev@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'Les devs de capco');
        $emailingCampaign->setObject(object: 'Veuillez confirmer votre email');
        $emailingCampaign->setContent(content: '<p>Pourquoi vous l\'avez toujours pas fait ?</p>');
        $emailingCampaign->setMailingList(mailingList: null);
        $emailingCampaign->setMailingInternal(mailingInternal: 'REGISTERED');
        $emailingCampaign->setSendAt(sendAt: (new DateTime(datetime: '2020-10-01')));
        $emailingCampaign->setStatus(status: 'SENT');
    };

    yield 'CampaignToThanksRegistered' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToThanksRegistered');
        $emailingCampaign->setName(name: 'Campagne pour remercier les inscrits confirmés');
        $emailingCampaign->setSenderEmail(senderEmail: 'dev@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'Les devs de capco');
        $emailingCampaign->setObject(object: 'Merci');
        $emailingCampaign->setContent(content: '<p>C\'est gentil d\'avoir participé.</p>');
        $emailingCampaign->setMailingList(mailingList: null);
        $emailingCampaign->setMailingInternal(mailingInternal: 'REGISTERED');
        $emailingCampaign->setSendAt(sendAt: (new DateTime(datetime: 'now'))->modify(modifier: '+ 2 years'));
        $emailingCampaign->setStatus(status: 'PLANNED');
    };

    yield 'CampaignToCovidParticipants' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToCovidParticipants');
        $emailingCampaign->setName(name: 'On envoie un message à ceux qui ont participé au projet Solidarité COVID-19');
        $emailingCampaign->setSenderEmail(senderEmail: 'dev@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'Les devs de capco');
        $emailingCampaign->setObject(object: 'Second confinement');
        $emailingCampaign->setContent(content: '<p>Je pense qu\'on va devoir relancer le projet.</p>');
        $emailingCampaign->setUnlayerConf(unlayerConf: '{"who":"agui"}');
        $emailingCampaign->setMailingList(mailingList: $fixtures->getReference(name: 'mailingListFromCovidProject', class: MailingList::class));
        $emailingCampaign->setMailingInternal(mailingInternal: null);
        $emailingCampaign->setSendAt(sendAt: null);
        $emailingCampaign->setStatus(status: 'DRAFT');
    };

    yield 'CampaignToProjectWithOwner' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToProjectWithOwner');
        $emailingCampaign->setName(name: 'Campagne pour le projet avec propriétaire');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'Théo qui assiste');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'userTheo', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'userTheo', class: User::class));
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'projectWithOwner', class: Project::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Vous vous souvenez de Théo ?');
    };

    yield 'CampaignToAgentDeLaVilleParticipants' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToAgentDeLaVilleParticipants');
        $emailingCampaign->setName(name: 'On envoie un message aux utilisateurs du group Agent de la ville');
        $emailingCampaign->setSenderEmail(senderEmail: 'dev@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'Mairie de true ville');
        $emailingCampaign->setObject(object: 'La ville est false');
        $emailingCampaign->setContent(content: '<p>Veuillez réparer la ville et la remettre à true.</p>');
        $emailingCampaign->setUnlayerConf(unlayerConf: '{"who":"agui"}');
        $emailingCampaign->setEmailingGroup(emailingGroup: $fixtures->getReference(name: 'group2', class: Group::class));
        $emailingCampaign->setMailingInternal(mailingInternal: null);
        $emailingCampaign->setSendAt(sendAt: null);
        $emailingCampaign->setStatus(status: 'DRAFT');
    };

    yield 'CampaignToOrganizationDraft' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToOrganizationDraft');
        $emailingCampaign->setName(name: 'Campagne pour le projet avec organization draft');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'orga');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'rapportEvaluation', class: Project::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'campagne orga');
        $emailingCampaign->setContent(content: '<p>Content</p>');
    };

    yield 'CampaignToOrganizationPlanned' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignToOrganizationPlanned');
        $emailingCampaign->setName(name: 'Campagne pour le projet avec organization planned');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'orga');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'organization2', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'valerieMassonDelmotte', class: User::class));
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'rapportEvaluation', class: Project::class));
        $emailingCampaign->setStatus(status: 'PLANNED');
        $emailingCampaign->setObject(object: 'campagne orga');
        $emailingCampaign->setContent(content: '<p>Content</p>');
    };

    yield 'CampaignWithMailingList' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithMailingList');
        $emailingCampaign->setName(name: 'Campagne avec mailing list');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne avec mailing list');
        $emailingCampaign->setContent(content: '<p>Campagne avec mailing list</p>');
        $emailingCampaign->setMailingList(mailingList: $fixtures->getReference(name: 'longMailingList', class: MailingList::class));
    };

    yield 'CampaignWithAllRegistered' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithAllRegistered');
        $emailingCampaign->setName(name: 'Campagne pour tout le monde');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne pour tout le monde');
        $emailingCampaign->setContent(content: '<p>Campagne pour tout le monde</p>');
        $emailingCampaign->setMailingInternal(mailingInternal: 'REGISTERED');
    };

    yield 'CampaignWithUserGroup' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithUserGroup');
        $emailingCampaign->setName(name: 'Campagne avec groupe de users');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne avec groupe de users');
        $emailingCampaign->setContent(content: '<p>Campagne avec groupe de users</p>');
        $emailingCampaign->setEmailingGroup(emailingGroup: $fixtures->getReference(name: 'groupEmailing', class: Group::class));
    };

    yield 'CampaignWithProjectCollectVote' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithProjectCollectVote');
        $emailingCampaign->setName(name: 'Campagne avec projet (vote au dépôt)');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne avec projet (vote au dépôt)');
        $emailingCampaign->setContent(content: '<p>Campagne avec projet (vote au dépôt)</p>');
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'projectForEmailingCollectVote', class: Project::class));
    };

    yield 'CampaignWithProjectSelectionVote' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithProjectSelectionVote');
        $emailingCampaign->setName(name: 'Campagne avec projet (vote à la sélection)');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne avec projet (vote à la sélection)');
        $emailingCampaign->setContent(content: '<p>Campagne avec projet (vote à la sélection)</p>');
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'projectForEmailingSelectionVote', class: Project::class));
    };

    yield 'CampaignWithProjectConsultation' => static function (PlatformFixtures $fixtures): Generator {
        $emailingCampaign = new EmailingCampaign();

        yield $emailingCampaign;
        $emailingCampaign->setId(id: 'CampaignWithProjectConsultation');
        $emailingCampaign->setName(name: 'Campagne avec projet (consultation)');
        $emailingCampaign->setSenderEmail(senderEmail: 'assistance@cap-collectif.com');
        $emailingCampaign->setSenderName(senderName: 'A. Sistance');
        $emailingCampaign->setOwner(owner: $fixtures->getReference(name: 'emailingAdmin', class: Owner::class));
        $emailingCampaign->setCreator(creator: $fixtures->getReference(name: 'emailingAdmin', class: User::class));
        $emailingCampaign->setStatus(status: 'DRAFT');
        $emailingCampaign->setObject(object: 'Campagne avec projet (consultation)');
        $emailingCampaign->setContent(content: '<p>Campagne avec projet (consultation)</p>');
        $emailingCampaign->setProject(project: $fixtures->getReference(name: 'projectForEmailingConsultation', class: Project::class));
    };
})();
