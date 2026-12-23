<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;

return (static function (): Generator {
    yield 'proposalRevision1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevision1');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'user4', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposal10', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'c\'est :poop:');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:01'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:00')));
    };

    yield 'proposalRevision2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevision2');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userMaximeQA', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'Manque le cout');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:02'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:01')));
    };

    yield 'proposalRevision3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevision3');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userJean', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposal11', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::REVISED);
        $proposalRevision->setReason(reason: 'Pas assez explicite');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:03'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:02')));
        $proposalRevision->setRevisedAt(revisedAt: (new DateTime(datetime: 'now'))->modify(modifier: '- 16 days'));
    };

    yield 'proposalRevisionExpired' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionExpired');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userSpyl', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'Révision expiré en attente');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:04'))->modify(modifier: '+ 5 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: 'now'))->modify(modifier: '- 6 days'));
    };

    yield 'proposalRevisionRevisedNotExpired' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionRevisedNotExpired');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userMaxime', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::REVISED);
        $proposalRevision->setReason(reason: 'Révision révisé avant échéance');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:05'))->modify(modifier: '+ 5 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:03')));
        $proposalRevision->setRevisedAt(revisedAt: (new DateTime(datetime: 'now'))->setTime(hour: 0, minute: 0));
    };

    yield 'proposalRevisionRevised' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionRevised');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userAgui', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::REVISED);
        $proposalRevision->setReason(reason: 'Révision just revised');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-01-01 00:05:06'))->modify(modifier: '+ 5 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:04')));
        $proposalRevision->setRevisedAt(revisedAt: (new DateTime(datetime: 'now'))->setTime(hour: 0, minute: 0));
    };

    yield 'proposalRevisionInPending1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionInPending1');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userMaximeQA', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf5', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'Changez votre description');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-03-10 00:05:02'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:01')));
    };

    yield 'proposalRevisionInPending2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionInPending2');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userMaximeQA', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'Titre pute à clique');
        $proposalRevision->setBody(body: '<p>Distinctio sunt exercitationem omnis quasi. Asperiores fugiat voluptatibus nihil sed vel ut.      Facere alias sunt voluptas quia qui expedita. Quaerat quia sunt impedit labore minima fugiat praesentium. Occaecati ad sunt officia rerum ex enim necessitatibus. Quia consequatur eos molestias voluptatem eum error. Voluptas id omnis cum voluptatem.</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-03-20 00:05:02'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:01')));
    };

    yield 'proposalRevisionInPending3' => static function (PlatformFixtures $fixtures): Generator {
        $proposalRevision = new ProposalRevision();

        yield $proposalRevision;
        $proposalRevision->setId(id: 'proposalRevisionInPending3');
        $proposalRevision->setAuthor(author: $fixtures->getReference(name: 'userAgui', class: Author::class));
        $proposalRevision->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf4', class: Proposal::class));
        $proposalRevision->setState(state: ProposalRevisionStateType::PENDING);
        $proposalRevision->setReason(reason: 'Choississez une zone d impacte');
        $proposalRevision->setBody(body: '<p>Bonjour</p><p></p><p></p><p>test</p><p>fin</p>');
        $proposalRevision->setCreatedAt(createdAt: (new DateTime(datetime: '2019-03-23 00:05:02'))->modify(modifier: '+ 16 days'));
        $proposalRevision->setExpiresAt(expiresAt: (new DateTime(datetime: '2030-05-23 00:05:01')));
    };
})();
