<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\VoteType;
use Doctrine\ORM\QueryBuilder;

class SelectionStepRepository extends AbstractStepRepository
{
    public function getVotableStepsForProject(Project $project, bool $asArray = false): iterable
    {
        $qb = $this->getEnabledQueryBuilder();
        $expr = $qb->expr();
        $qb->leftJoin(join: 'ss.projectAbstractStep', alias: 'pas')
            ->andWhere($expr->neq(x: 'ss.voteType', y: VoteType::DISABLED))
            ->andWhere('pas.project = :project')
            ->setParameter(key: 'project', value: $project)
            ->orderBy(sort: 'pas.position')
        ;

        $query = $qb->getQuery();

        return $asArray ? $query->getArrayResult() : $query->getResult();
    }

    public function findProposalArchivableSteps(): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->where(predicates: 's.proposalArchivedTime > 0')
            ->andWhere('s.voteThreshold > 0')
        ;

        return $qb->getQuery()->getResult();
    }

    public function findProjectMediatorsProposalsVotes(string $projectId): array
    {
        $sql = 'SELECT v.id as vote_id, v.proposal_id, p.title, p.reference, v.created_at, v.is_accounted, v.position, v.participant_id, p2.lastname, p2.firstname, p2.usage_firstname, p2.usage_lastname, p2.date_of_birth, p2.postal_address, p2.email, p2.phone, u.id as mediator_id, u.username,
                       (u.deleted_account_at IS NOT NULL OR u.anonymized_at IS NOT NULL) AS mediator_is_anonymized
                FROM votes v
                         JOIN project_abstractstep pas on v.selection_step_id = pas.step_id
                         JOIN proposal p on v.proposal_id = p.id
                         JOIN participant p2 on v.participant_id = p2.id
                         JOIN mediator m on v.mediator_id = m.id
                JOIN fos_user u on u.id = m.user_id
                WHERE v.mediator_id is not null and pas.project_id = :projectId
        ';

        return $this->getEntityManager()
            ->getConnection()
            ->executeQuery(sql: $sql, params: ['projectId' => $projectId])
            ->fetchAllAssociative()
        ;
    }

    /**
     * @return array<SelectionStep>
     */
    public function findByParticipantWithVotes(Participant $participant): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->join(join: 's.selectionVotes', alias: 'v')
            ->where(predicates: 'v.participant = :participant')
            ->setParameter(key: 'participant', value: $participant)
        ;

        return $qb->getQuery()->getResult();
    }

    /**
     * @return array<SelectionStep>
     */
    public function findWithVotes(): array
    {
        $qb = $this->createQueryBuilder(alias: 's')
            ->join(join: 's.selectionVotes', alias: 'v')
        ;

        return $qb->getQuery()->getResult();
    }

    private function getEnabledQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder(alias: 'ss')->where(predicates: 'ss.isEnabled = 1');
    }
}
