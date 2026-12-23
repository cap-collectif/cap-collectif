<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\ProposalAnalysis;
use Capco\AppBundle\Entity\ProposalAnalysisComment;

return (static function (): Generator {
    yield 'proposalAnalysisComment1' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysisComment = new ProposalAnalysisComment();

        yield $proposalAnalysisComment;
        $proposalAnalysisComment->setId(id: 'proposalAnalysisComment1');
        $proposalAnalysisComment->setProposalAnalysis(proposalAnalysis: $fixtures->getReference(name: 'proposalAnalysis1', class: ProposalAnalysis::class));
        $proposalAnalysisComment->setAuthor(author: $fixtures->getReference(name: 'userSupervisor', class: Author::class));
        $proposalAnalysisComment->setBody(body: 'Commentaire');
        $publishedAt = (new DateTime(datetime: '2018-02-16 00:00:00'))->modify(modifier: '+ 1 days');
        $proposalAnalysisComment->setPublishedAt(publishedAt: $publishedAt);
        $proposalAnalysisComment->setCreatedAt(value: $publishedAt);
        $proposalAnalysisComment->setUpdatedAt(value: $publishedAt);
    };

    yield 'proposalAnalysisComment2' => static function (PlatformFixtures $fixtures): Generator {
        $proposalAnalysisComment = new ProposalAnalysisComment();

        yield $proposalAnalysisComment;
        $proposalAnalysisComment->setId(id: 'proposalAnalysisComment2');
        $proposalAnalysisComment->setProposalAnalysis(proposalAnalysis: $fixtures->getReference(name: 'proposalAnalysis1', class: ProposalAnalysis::class));
        $proposalAnalysisComment->setAuthor(author: $fixtures->getReference(name: 'userSupervisor', class: Author::class));
        $proposalAnalysisComment->setBody(body: 'Commentaire');
        $publishedAt = (new DateTime(datetime: '2019-02-16 00:00:00'))->modify(modifier: '+ 1 days');
        $proposalAnalysisComment->setPublishedAt(publishedAt: $publishedAt);
        $proposalAnalysisComment->setCreatedAt(value: $publishedAt);
        $proposalAnalysisComment->setUpdatedAt(value: $publishedAt);
    };
})();
