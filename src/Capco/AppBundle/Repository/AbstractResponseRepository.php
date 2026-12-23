<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\Reply;
use Doctrine\ORM\EntityRepository;

class AbstractResponseRepository extends EntityRepository
{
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
