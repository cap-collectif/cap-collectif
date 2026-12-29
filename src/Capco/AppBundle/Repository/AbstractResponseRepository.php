<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Enum\ContributionCompletionStatus;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<AbstractResponse> */
class AbstractResponseRepository extends EntityRepository
{
    /** @return AbstractResponse[] */
    public function findReplyResponsesByQuestion(AbstractQuestion $question, Questionnaire $questionnaire): array
    {
        // Other resolvers can disable the completion status filter in the same GraphQL request.
        return $this->createQueryBuilder(alias: 'response')
            ->innerJoin(join: 'response.reply', alias: 'reply')
            ->where(predicates: 'response.question = :question')
            ->andWhere('reply.questionnaire = :questionnaire')
            ->andWhere('reply.completionStatus = :completed')
            ->andWhere('reply.draft = false')
            ->andWhere('reply.published = true')
            ->setParameter(key: 'question', value: $question)
            ->setParameter(key: 'questionnaire', value: $questionnaire)
            ->setParameter(key: 'completed', value: ContributionCompletionStatus::COMPLETED)
            ->getQuery()
            ->getResult()
        ;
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
