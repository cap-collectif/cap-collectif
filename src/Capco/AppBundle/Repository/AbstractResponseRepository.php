<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Doctrine\ORM\EntityRepository;

class AbstractResponseRepository extends EntityRepository
{
    /**
     * @param list<Proposal>     $proposals
     * @param array<int, string> $questionTitlesByFormReference
     *
     * @return array<string, ValueResponse>
     */
    public function findValueResponsesByProposalId(
        array $proposals,
        array $questionTitlesByFormReference
    ): array {
        if ([] === $proposals || [] === $questionTitlesByFormReference) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder(alias: 'response')
            ->addSelect('question', 'proposal', 'proposalForm')
            ->innerJoin(join: 'response.question', alias: 'question')
            ->innerJoin(join: 'response.proposal', alias: 'proposal')
            ->innerJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->andWhere('proposal IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposals)
        ;
        $conditions = $queryBuilder->expr()->orX();
        foreach ($questionTitlesByFormReference as $formReference => $questionTitle) {
            $conditions->add(arg: $queryBuilder->expr()->andX(
                "proposalForm.reference = :formReference{$formReference}",
                "question.title = :questionTitle{$formReference}"
            ));
            $queryBuilder
                ->setParameter(key: "formReference{$formReference}", value: $formReference)
                ->setParameter(key: "questionTitle{$formReference}", value: $questionTitle)
            ;
        }

        $responsesByProposalId = [];
        foreach ($queryBuilder->andWhere($conditions)->getQuery()->getResult() as $response) {
            if (!$response instanceof ValueResponse || null === $response->getProposal()) {
                continue;
            }

            $responsesByProposalId[$response->getProposal()->getId()] = $response;
        }

        return $responsesByProposalId;
    }

    /**
     * @param list<Proposal>           $proposals
     * @param array<int, list<string>> $questionTitlesByFormReference
     *
     * @return array<string, array<string, ValueResponse>>
     */
    public function findValueResponsesByProposalIdAndQuestionTitle(
        array $proposals,
        array $questionTitlesByFormReference
    ): array {
        if ([] === $proposals || [] === $questionTitlesByFormReference) {
            return [];
        }

        $queryBuilder = $this->createQueryBuilder(alias: 'response')
            ->addSelect('question', 'proposal', 'proposalForm')
            ->innerJoin(join: 'response.question', alias: 'question')
            ->innerJoin(join: 'response.proposal', alias: 'proposal')
            ->innerJoin(join: 'proposal.proposalForm', alias: 'proposalForm')
            ->andWhere('proposal IN (:proposals)')
            ->setParameter(key: 'proposals', value: $proposals)
        ;
        $conditions = $queryBuilder->expr()->orX();
        foreach ($questionTitlesByFormReference as $formReference => $questionTitles) {
            $conditions->add(arg: $queryBuilder->expr()->andX(
                "proposalForm.reference = :structureFormReference{$formReference}",
                "question.title IN (:structureQuestionTitles{$formReference})"
            ));
            $queryBuilder
                ->setParameter(key: "structureFormReference{$formReference}", value: $formReference)
                ->setParameter(key: "structureQuestionTitles{$formReference}", value: $questionTitles)
            ;
        }

        $responsesByProposalIdAndQuestionTitle = [];
        foreach ($queryBuilder->andWhere($conditions)->getQuery()->getResult() as $response) {
            if (!$response instanceof ValueResponse || null === $response->getProposal()) {
                continue;
            }

            $responsesByProposalIdAndQuestionTitle[$response->getProposal()->getId()][
                $response->getQuestion()->getTitle()
            ] = $response;
        }

        return $responsesByProposalIdAndQuestionTitle;
    }

    public function getByReplyAsArray($replyId): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->addSelect(select: 'question')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->andWhere('r.reply = :reply')
            ->setParameter(key: 'reply', value: $replyId)
        ;

        return $qb->getQuery()->getArrayResult();
    }

    public function getByProposal(Proposal $proposal, bool $showPrivate = false): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->addSelect(select: 'question')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'question.questionnaireAbstractQuestion', alias: 'questionnaire_abstract_question')
            ->andWhere('r.proposal = :proposal')
            ->orderBy(sort: 'questionnaire_abstract_question.position', order: 'ASC')
            ->setParameter(key: 'proposal', value: $proposal->getId())
        ;
        if (!$showPrivate) {
            $qb->andWhere('question.private = false');
        }

        return $qb->getQuery()->getResult();
    }

    public function getByReply(Reply $reply, bool $showPrivate = false): iterable
    {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->addSelect(select: 'question')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'question.questionnaireAbstractQuestion', alias: 'questionnaire_abstract_question')
            ->andWhere('r.reply = :reply')
            ->orderBy(sort: 'questionnaire_abstract_question.position', order: 'ASC')
            ->setParameter(key: 'reply', value: $reply->getId())
        ;
        if (!$showPrivate) {
            $qb->andWhere('question.private = false');
        }

        return $qb->getQuery()->getResult();
    }

    public function getByEvaluation(
        ProposalEvaluation $evaluation,
        bool $showPrivate = false
    ): iterable {
        $qb = $this->createQueryBuilder(alias: 'r')
            ->addSelect(select: 'question')
            ->leftJoin(join: 'r.question', alias: 'question')
            ->leftJoin(join: 'question.questionnaireAbstractQuestion', alias: 'questionnaire_abstract_question')
            ->andWhere('r.proposalEvaluation = :evaluation')
            ->orderBy(sort: 'questionnaire_abstract_question.position', order: 'ASC')
            ->setParameter(key: 'evaluation', value: $evaluation->getId())
        ;
        if (!$showPrivate) {
            $qb->andWhere('question.private = false');
        }

        return $qb->getQuery()->getResult();
    }

    public function hydrateFromIds(array $ids): array
    {
        $qb = $this->createQueryBuilder(alias: 'r');
        $qb->where(predicates: 'r.id IN (:ids)')->setParameter(key: 'ids', value: $ids);

        return $qb->getQuery()->getResult();
    }
}
