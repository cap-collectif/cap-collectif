<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\MediaResponse;

return (static function (): Generator {
    yield 'mediaResponse1' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion1', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'MediaCapcoSite', class: Media::class), $fixtures->getReference(name: 'ProfilePicSpyl', class: Media::class)]);
    };

    yield 'mediaResponse2' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion2', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal1', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class), $fixtures->getReference(name: 'ProfilePicXavier', class: Media::class), $fixtures->getReference(name: 'MediaFilePdf', class: Media::class)]);
    };

    yield 'mediaResponse3' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion2', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal2', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class), $fixtures->getReference(name: 'ProfilePicXavier', class: Media::class), $fixtures->getReference(name: 'MediaFilePdf', class: Media::class)]);
    };

    yield 'mediaResponse4' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion2', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal12', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class), $fixtures->getReference(name: 'ProfilePicXavier', class: Media::class), $fixtures->getReference(name: 'MediaFilePdf', class: Media::class)]);
    };

    yield 'mediaResponse5' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion3', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal106', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'MediaCapcoSite', class: Media::class), $fixtures->getReference(name: 'ProfilePicSpyl', class: Media::class)]);
    };

    yield 'mediaResponse6' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestion4', class: AbstractQuestion::class));
        $mediaResponse->setProposal(proposal: $fixtures->getReference(name: 'proposal106', class: Proposal::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'ProfilePicSfavot', class: Media::class), $fixtures->getReference(name: 'ProfilePicXavier', class: Media::class), $fixtures->getReference(name: 'MediaFilePdf', class: Media::class)]);
    };

    yield 'mediaResponseIdfGenshinImpactPictureOmar' => static function (PlatformFixtures $fixtures): Generator {
        $mediaResponse = new MediaResponse();

        yield $mediaResponse;
        $mediaResponse->setQuestion(question: $fixtures->getReference(name: 'mediaquestionIdfQuestionnaireEvaluation', class: AbstractQuestion::class));
        $mediaResponse->setAnalysis(analysis: $fixtures->getReference(name: 'proposalAnalysisIdf1Omar', class: ProposalAnalysis::class));
        $mediaResponse->setMedias(medias: [$fixtures->getReference(name: 'AnalysisPictureIdfGenshinImpactOmar', class: Media::class)]);
    };
})();
