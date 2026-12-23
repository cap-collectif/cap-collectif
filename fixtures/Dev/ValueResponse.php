<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\UserBundle\Entity\User;

return (static function (): Generator {
    yield 'response1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $valueResponse->setValue(value: 'souhaitable');
        $valueResponse->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:01:00'));
    };

    yield 'response2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $valueResponse->setValue(value: '250 000 €');
        $valueResponse->setUser(user: $fixtures->getReference(name: 'userWelcomattic', class: User::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:02:00'));
    };

    yield 'response3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $valueResponse->setValue(value: 'souhaitable');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:03:00'));
    };

    yield 'response4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $valueResponse->setValue(value: '1 million !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:04:00'));
    };

    yield 'response5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal3', class: Proposal::class));
        $valueResponse->setValue(value: 'réponse obligatoire');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:05:00'));
    };

    yield 'response6' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal4', class: Proposal::class));
        $valueResponse->setValue(value: 'réponse obligatoire');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:06:00'));
    };

    yield 'response7' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal5', class: Proposal::class));
        $valueResponse->setValue(value: 'réponse obligatoire');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:07:00'));
    };

    yield 'response8' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal6', class: Proposal::class));
        $valueResponse->setValue(value: 'réponse obligatoire');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:08:00'));
    };

    yield 'response9' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply1', class: Reply::class));
        $valueResponse->setValue(value: 'Trop bien ! On va voir de supers athlètes à Paris !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:09:00'));
    };

    yield 'response10' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply1', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Guild Wars 2']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:10:00'));
    };

    yield 'response11' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: 'Youpi ! J\'adore des JO');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:11:00'));
    };

    yield 'response12' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Natation', 'Sports collectifs'], 'other' => 'Civilization 6']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:12:00'));
    };

    yield 'response13' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Maxime Arrouard'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:13:00'));
    };

    yield 'response14' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion8', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation1', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: 'Cette proposition me parait inadaptée.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:14:00'));
    };

    yield 'response15' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation1', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: 'Cette évaluation est effectivement utile, mais ce n\'est clairement pas prioritaire.');
        $valueResponse->setIaSentiment(iaSentiment: 'MIXED');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:15:00'));
    };

    yield 'response16' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation1', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Incohérente', 'Que de la publicité (mensongère en plus !)'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:16:00'));
    };

    yield 'response17' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation1', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Je dis oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:17:00'));
    };

    yield 'response18' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion8', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: 'Cette proposition est top.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:18:00'));
    };

    yield 'response19' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: 'Cette évaluation est hyper utile, à accepter.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:19:00'));
    };

    yield 'response20' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Incohérente'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:20:00'));
    };

    yield 'response21' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Je dis non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:21:00'));
    };

    yield 'response22' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Réalisable', 'Importante', 'Compréhensible'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:22:00'));
    };

    yield 'response22-bis' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion11', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation3', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['Réalisable', 'Compréhensible', 'Importante'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:23:00'));
    };

    yield 'response23' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation2', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => [], 'other' => 'Pas la folie tout ça…']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:24:00'));
    };

    yield 'response24' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion8', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation3', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: 'Proposition que ma femme approuve ... Pas moi.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:25:00'));
    };

    yield 'response25' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation3', class: ProposalEvaluation::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:26:00'));
        $valueResponse->setValue(value: 'Que dire de plus ?');
    };

    yield 'response26' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion9', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation3', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['C\'est de la diffamation !', 'Que de la publicité (mensongère en plus !)'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:27:00'));
    };

    yield 'response27' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion10', class: AbstractQuestion::class));
        $valueResponse->setProposalEvaluation(proposalEvaluation: $fixtures->getReference(name: 'proposalEvaluation3', class: ProposalEvaluation::class));
        $valueResponse->setValue(value: ['labels' => ['J\'ai rien compris'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:28:00'));
    };

    yield 'response28' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply5', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Natation'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:29:00'));
    };

    yield 'response29' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion6', class: AbstractQuestion::class));
        $valueResponse->setValue(value: 'Champ obligatoire inscription');
        $valueResponse->setUser(user: $fixtures->getReference(name: 'user666', class: User::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:30:00'));
    };

    yield 'response30' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion7', class: AbstractQuestion::class));
        $valueResponse->setValue(value: 'Champ non obligatoire inscription');
        $valueResponse->setUser(user: $fixtures->getReference(name: 'user666', class: User::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:31:00'));
    };

    yield 'response31' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion5', class: AbstractQuestion::class));
        $valueResponse->setValue(value: 'Sangohan');
        $valueResponse->setUser(user: $fixtures->getReference(name: 'user666', class: User::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:32:00'));
    };

    yield 'response32' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply7', class: Reply::class));
        $valueResponse->setValue(value: 'Trop cool ! On va voir Tibo qui cours en slip !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:33:00'));
    };

    yield 'response33' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: 'Assez fort (Mon sonotone est mal réglé)');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:34:00'));
    };

    yield 'response34' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion6', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Logo 1'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:35:00'));
    };

    yield 'response35' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion3', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply6', class: Reply::class));
        $valueResponse->setValue(value: 'Pas assez fort (Mon sonotone est en panne)');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:36:00'));
    };

    yield 'response36' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply7', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:37:00'));
    };

    yield 'response37' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Au top'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:38:00'));
    };

    yield 'response38' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Il bluffe'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:39:00'));
    };

    yield 'response39' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply6', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Incohérente'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:40:00'));
    };

    yield 'response40' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion8', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply7', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Au top'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:41:00'));
    };

    yield 'response41' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion14', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply8', class: Reply::class));
        $valueResponse->setValue(value: 'secret');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:42:00'));
    };

    yield 'response42' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal12', class: Proposal::class));
        $valueResponse->setValue(value: 'pas souhaitable');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:43:00'));
    };

    yield 'response43' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal12', class: Proposal::class));
        $valueResponse->setValue(value: '3 millions !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:44:00'));
    };

    yield 'response44' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal106', class: Proposal::class));
        $valueResponse->setValue(value: 'souhaitable');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:45:00'));
    };

    yield 'response45' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion3', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal106', class: Proposal::class));
        $valueResponse->setValue(value: '250 000 €');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:46:00'));
    };

    yield 'response46' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion7', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal12', class: Proposal::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Il bluffe'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:47:00'));
    };

    yield 'response47' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion18', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal12', class: Proposal::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Sans profession'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:47:00'));
    };

    yield 'response48' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion18', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply6', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Profession libérale'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:27:00'));
    };

    yield 'response1IdfProposal1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Renseigner la présentation de mon Grand Projet'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:47:00'));
    };

    yield 'response2IdfProposal1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandProjet1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf1', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Un autre organisme privé'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:48:00'));
    };

    yield 'response1IdfProposal2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Déposer un Projet Local'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:49:00'));
    };

    yield 'response2IdfProposal2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Une association'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:50:00'));
    };

    yield 'response3IdfProposal3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocalAssociation1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf2', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['J’ai un numéro SIRET'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:51:00'));
    };

    yield 'response1IdfProposal3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfGrandOrLocal', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Déposer un Projet Local'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:51:00'));
    };

    yield 'response2IdfProposal3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionIdfProjetLocal1', class: AbstractQuestion::class));
        $valueResponse->setProposal(proposal: $fixtures->getReference(name: 'proposalIdf3', class: Proposal::class));
        $valueResponse->setValue(value: ['labels' => ['Une entreprise'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:52:00'));
    };

    yield 'response1IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:52:00'));
    };

    yield 'response2IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Oui');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:53:00'));
    };

    yield 'response3IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:54:00'));
    };

    yield 'response4IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:55:00'));
    };

    yield 'response5IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:55:00'));
    };

    yield 'response6IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Positif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:56:00'));
    };

    yield 'response7IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:57:00'));
    };

    yield 'response8IdfProposal1EvalAgui' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Agui', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:58:00'));
    };

    yield 'response1IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 02:59:00'));
    };

    yield 'response2IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Non');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:00:00'));
    };

    yield 'response3IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:01:00'));
    };

    yield 'response4IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:02:00'));
    };

    yield 'response5IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:03:00'));
    };

    yield 'response6IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Positif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:04:00'));
    };

    yield 'response7IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:05:00'));
    };

    yield 'response8IdfProposal1EvalVinc' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Vinc', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:06:00'));
    };

    yield 'response1IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:07:00'));
    };

    yield 'response2IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Oui');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:08:00'));
    };

    yield 'response3IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:09:00'));
    };

    yield 'response4IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:10:00'));
    };

    yield 'response5IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:10:00'));
    };

    yield 'response6IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Négatif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:11:00'));
    };

    yield 'response7IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:12:00'));
    };

    yield 'response8IdfProposal1EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:13:00'));
    };

    yield 'response1IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:14:00'));
    };

    yield 'response2IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Oui');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:15:00'));
    };

    yield 'response3IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:16:00'));
    };

    yield 'response4IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:17:00'));
    };

    yield 'response5IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:18:00'));
    };

    yield 'response6IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:19:00'));
        $valueResponse->setValue(value: ['labels' => ['Négatif'], 'other' => null]);
    };

    yield 'response7IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:19:00'));
    };

    yield 'response8IdfProposal1EvalOmar' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:20:00'));
    };

    yield 'response1IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:20:00'));
    };

    yield 'response2IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Oui');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:21:00'));
    };

    yield 'response3IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:22:00'));
    };

    yield 'response4IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:23:00'));
    };

    yield 'response5IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:24:00'));
    };

    yield 'response6IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Positif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:25:00'));
    };

    yield 'response7IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:26:00'));
    };

    yield 'response8IdfProposal2EvalJpec' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf2Jpec', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:27:00'));
    };

    yield 'response1IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:27:00'));
    };

    yield 'response2IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Non');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:28:00'));
    };

    yield 'response3IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:28:00'));
    };

    yield 'response4IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:29:00'));
    };

    yield 'response5IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:30:00'));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
    };

    yield 'response6IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Négatif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:31:00'));
    };

    yield 'response7IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:32:00'));
    };

    yield 'response8IdfProposal3EvalTheo' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Theo', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:33:00'));
    };

    yield 'response1IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:34:00'));
    };

    yield 'response2IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Oui');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:34:00'));
    };

    yield 'response3IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:35:00'));
    };

    yield 'response4IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:35:00'));
    };

    yield 'response5IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:36:00'));
    };

    yield 'response6IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Négatif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:38:00'));
    };

    yield 'response7IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:39:00'));
    };

    yield 'response8IdfProposal3EvalMaxime' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Maxime', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:40:00'));
    };

    yield 'response1IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:41:00'));
    };

    yield 'response2IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Non');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:42:00'));
    };

    yield 'response3IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf3', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:43:00'));
    };

    yield 'response4IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf4', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Oui'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:44:00'));
    };

    yield 'response5IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf5', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Non'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:45:00'));
    };

    yield 'response6IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestionEvalIdf6', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: ['labels' => ['Positif'], 'other' => null]);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:46:00'));
    };

    yield 'response7IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval1', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 'Pas d\'observations, à part que c\'est merveilleux.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:47:00'));
    };

    yield 'response8IdfProposal3EvalMickael' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestionIdfEval2', class: AbstractQuestion::class));
        $valueResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf3Mickael', class: ProposalAnalysis::class));
        $valueResponse->setValue(value: 100);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:48:00'));
    };

    yield 'majorityDecision1Answer0' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport1', class: Reply::class));
        $valueResponse->setValue(value: null);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:45:00'));
    };

    yield 'majorityDecision1Answer1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport1', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:48:00'));
    };

    yield 'majorityDecision1Answer2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport2', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:49:00'));
    };

    yield 'majorityDecision1Answer3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport3', class: Reply::class));
        $valueResponse->setValue(value: 4);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:49:00'));
    };

    yield 'majorityDecision1Answer4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport4', class: Reply::class));
        $valueResponse->setValue(value: 3);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:50:00'));
    };

    yield 'majorityDecision1Answer5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport5', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:51:00'));
    };

    yield 'majorityDecision1Answer6' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport6', class: Reply::class));
        $valueResponse->setValue(value: 5);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:52:00'));
    };

    yield 'majorityDecision1Answer7' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecision1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyExport7', class: Reply::class));
        $valueResponse->setValue(value: 2);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:52:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'reply2', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:53:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority6', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:54:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority7', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:55:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority8', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:56:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority9', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:57:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell6' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority10', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:58:00'));
    };

    yield 'majorityDecisionWeebAnswerVeryWell7' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority11', class: Reply::class));
        $valueResponse->setValue(value: 0);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 03:59:00'));
    };

    yield 'majorityDecisionWeebAnswerWell1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority12', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:00:00'));
    };

    yield 'majorityDecisionWeebAnswerWell2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority13', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:01:00'));
    };

    yield 'majorityDecisionWeebAnswerWell3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority14', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:02:00'));
    };

    yield 'majorityDecisionWeebAnswerWell4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority15', class: Reply::class));
        $valueResponse->setValue(value: 1);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:03:00'));
    };

    yield 'majorityDecisionWeebAnswerPassable1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority16', class: Reply::class));
        $valueResponse->setValue(value: 3);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:04:00'));
    };

    yield 'majorityDecisionWeebAnswerPassable2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority17', class: Reply::class));
        $valueResponse->setValue(value: 3);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:04:00'));
    };

    yield 'majorityDecisionWeebAnswerNotPassable1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority18', class: Reply::class));
        $valueResponse->setValue(value: 4);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:05:00'));
    };

    yield 'majorityDecisionWeebAnswerNotPassable2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority19', class: Reply::class));
        $valueResponse->setValue(value: 4);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:05:00'));
    };

    yield 'majorityDecisionWeebAnswerNotPassable3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'majorityDecisionWeeb', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyMajority20', class: Reply::class));
        $valueResponse->setValue(value: 4);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:06:00'));
    };

    yield 'responseTagCloud1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud1');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud1', class: Reply::class));
        $valueResponse->setValue(value: 'Incroyable ! Tout ces sportifs la wow.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:07:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud1', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War 2: Warhammer']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:08:00'));
    };

    yield 'responseTagCloud3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud3');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud2', class: Reply::class));
        $valueResponse->setValue(value: 'Oui c\'est vraiment trop cool.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:09:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud2', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War: Three Kingdoms ']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:10:00'));
    };

    yield 'responseTagCloud5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud5');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud3', class: Reply::class));
        $valueResponse->setValue(value: 'Ca va être fou ! Des sportifs de hauts niveaux.');
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud6' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud3', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War Saga: Troy']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:11:00'));
    };

    yield 'responseTagCloud7' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud7');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud4', class: Reply::class));
        $valueResponse->setValue(value: 'C\'est génial ! On va se régaler. mais');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:12:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud8' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud4', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War: Warhammer']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:13:00'));
    };

    yield 'responseTagCloud9' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud9');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud5', class: Reply::class));
        $valueResponse->setValue(value: 'Il va y avoir du divertissement ! Et des sportifs ou !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:14:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud10' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud5', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War: Rome']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:14:00'));
    };

    yield 'responseTagCloud11' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud11');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud6', class: Reply::class));
        $valueResponse->setValue(value: 'Incroyable ! Tout ces sportifs la wow. est');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:15:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud12' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud6', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War: Britannia']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:16:00'));
    };

    yield 'responseTagCloud13' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud13');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud7', class: Reply::class));
        $valueResponse->setValue(value: 'Bof, non pas trop ça va faire du bruit Donc !');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:17:00'));
        $valueResponse->setIaCategory(iaCategory: null);
        $valueResponse->setIaSentiment(iaSentiment: 'NEGATIVE');
    };

    yield 'responseTagCloud14' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud7', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Total War 3: Warhammer']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:17:00'));
    };

    yield 'responseTagCloud15' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud15');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud8', class: Reply::class));
        $valueResponse->setValue(value: 'Pas trop non plus, j\'aime pas le sport. or');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:18:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'NEGATIVE');
        $valueResponse->setIaReadability(iaReadability: 37);
    };

    yield 'responseTagCloud16' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud8', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Plus d\'idées de jeux.']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:18:00'));
    };

    yield 'responseTagCloud17' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud17');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud9', class: Reply::class));
        $valueResponse->setValue(value: 'Le sport c\'est cool');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:19:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud18' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud9', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Un jeu stylé de fou.']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:19:00'));
    };

    yield 'responseTagCloud19' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud19');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud10', class: Reply::class));
        $valueResponse->setValue(value: 'Enfin un peu de divertissement. Car le divertissement c\'est bien à la maison.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:20:00'));
        $valueResponse->setIaCategory(iaCategory: 'home');
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
    };

    yield 'responseTagCloud20' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud10', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. J']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:21:00'));
    };

    yield 'responseTagCloud21' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud21');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud11', class: Reply::class));
        $valueResponse->setValue(value: 'L\'autre jour j\'étais à la boulangerie des sportifs, des sportifs ? Oui mec des sportifs. Jure des sportifs ? Oui oui des sportfs qui font du sport et du bruit et des phrases un peu longues pour le divertissement à Paris, cette phrase va plus vouloir rien dire mais c\'est pas mal et ça régale.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:22:00'));
        $valueResponse->setIaCategory(iaCategory: 'bakery');
        $valueResponse->setIaSentiment(iaSentiment: 'NEUTRAL');
    };

    yield 'responseTagCloud22' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud11', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. T']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:23:00'));
    };

    yield 'responseTagCloud23' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud23');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud12', class: Reply::class));
        $valueResponse->setValue(value: 'Aller encore une autre phrase un peu longue parce que bon il faut bien tester tout les cas, comme le cas K , et le cas K des lapins c\'est caca, c\'est incroyable et fou non comme le lundi à Paris');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:24:00'));
        $valueResponse->setIaCategory(iaCategory: 'literacy');
        $valueResponse->setIaSentiment(iaSentiment: 'NEUTRAL');
        $valueResponse->addStarCrafter(starCrafter: $fixtures->getReference(name: 'userTheo', class: User::class));
        $valueResponse->addStarCrafter(starCrafter: $fixtures->getReference(name: 'user4', class: User::class));
    };

    yield 'responseTagCloud24' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud12', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. M']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:25:00'));
    };

    yield 'responseTagCloud25' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud25');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud13', class: Reply::class));
        $valueResponse->setValue(value: 'Une autre phrase, parce que le mot phrase il va finir par pas mal remonté au final dans toutes ces réponses qui sont censées être liées au sport. Mais bon a cause du covid y\'a plus trop de sport en vrai ou alors tu en fait à la maison mais c\'est un peu ghetto quand même tu trouve pas ?');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:26:00'));
        $valueResponse->setIaCategory(iaCategory: '/literacy');
        $valueResponse->setIaSentiment(iaSentiment: 'NEUTRAL');
    };

    yield 'responseTagCloud26' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud13', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. B']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:27:00'));
    };

    yield 'responseTagCloud27' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud27');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud14', class: Reply::class));
        $valueResponse->setValue(value: 'D\'ailleurs en parlant de sports et de sportifs, je suis toujours aussi dégouté que l\'escalade ce soit toujours fermé ça se trouve en 2024 ça aurait pu être moi aux JO à flex sur des murs de fou la. Je continue à remplir un peu cette ligne histoire de faire genre je suis une longue phrase de sportif.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:28:00'));
        $valueResponse->setIaCategory(iaCategory: '/literacy/complaint');
        $valueResponse->setIaSentiment(iaSentiment: 'NEGATIVE');
    };

    yield 'responseTagCloud28' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud14', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. G']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 05:28:00'));
    };

    yield 'responseTagCloud29' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseTagCloud29');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simplequestion2', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud15', class: Reply::class));
        $valueResponse->setValue(value: 'Et une petite dernière pour la route quand même juste pour vous demandez comment vous allez ? Et la je rajoute des petits mots clés tels que : sportifs, sport, JO, athlètes, beurre de cacahuète, bruit, divertissement, sirop d\'érable, une bouteille d\'huile et des raviolis mais je crois que je viens de lire ma liste de course en même temps.');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:29:00'));
        $valueResponse->setIaCategory(iaCategory: 'sport');
        $valueResponse->setIaSentiment(iaSentiment: 'NEUTRAL');
        $valueResponse->setIaReadability(iaReadability: 80);
    };

    yield 'responseTagCloud30' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'xQuestion1', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyTagCloud15', class: Reply::class));
        $valueResponse->setValue(value: ['labels' => ['Athlétisme', 'Sports collectifs'], 'other' => 'Bon chance Agui pour le nuage de mots. !']);
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
    };

    yield 'responseAnonymousQuestionnaire1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setId(id: 'responseAnonymousQuestionnaire1');
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyAnonymous1', class: Reply::class));
        $valueResponse->setValue(value: 'bien');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
        $valueResponse->setIaReadability(iaReadability: 7.53);
    };

    yield 'responseAnonymousQuestionnaire2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyAnonymous2', class: Reply::class));
        $valueResponse->setValue(value: 'bien bien bien');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
        $valueResponse->setIaReadability(iaReadability: 12);
    };

    yield 'responseAnonymousQuestionnaire3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyQuestionnaireAnon', class: Reply::class));
        $valueResponse->setValue(value: 'i am admin');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
        $valueResponse->setIaReadability(iaReadability: 10);
    };

    yield 'responseAnonymousQuestionnaire4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyQuestionnaireAnonDraft', class: Reply::class));
        $valueResponse->setValue(value: 'i am not admin snif');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
        $valueResponse->setIaReadability(iaReadability: 9.43);
    };

    yield 'responseAnonymousQuestionnaire5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionAnonymousQuestionnaire', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyAnonymousDraft', class: Reply::class));
        $valueResponse->setValue(value: 'who am i');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2021-01-01 04:30:00'));
        $valueResponse->setIaSentiment(iaSentiment: 'POSITIVE');
        $valueResponse->setIaReadability(iaReadability: 11.11);
    };

    yield 'responseEmailingCampaign1' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyEmailingCampaign1', class: Reply::class));
        $valueResponse->setValue(value: 'Bonjour');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10 02:09:00'));
    };

    yield 'responseEmailingCampaign2' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyEmailingCampaign2', class: Reply::class));
        $valueResponse->setValue(value: 'Hello');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10 02:10:00'));
    };

    yield 'responseEmailingCampaign3' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyEmailingCampaign3', class: Reply::class));
        $valueResponse->setValue(value: 'Au revoir');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10 02:11:00'));
    };

    yield 'responseEmailingCampaign4' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyEmailingCampaign4', class: Reply::class));
        $valueResponse->setValue(value: 'Good bye');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10 02:12:00'));
    };

    yield 'responseEmailingCampaign5' => static function (PlatformFixtures $fixtures): Generator {
        $valueResponse = new ValueResponse();

        yield $valueResponse;
        $valueResponse->setQuestion(question: $fixtures->getReference(name: 'simpleQuestionEmailingCampaign', class: AbstractQuestion::class));
        $valueResponse->setReply(reply: $fixtures->getReference(name: 'replyEmailingCampaign5', class: Reply::class));
        $valueResponse->setValue(value: 'Meh je sais pas');
        $valueResponse->setCreatedAt(createdAt: new DateTime(datetime: '2025-07-10 02:13:00'));
    };
})();
