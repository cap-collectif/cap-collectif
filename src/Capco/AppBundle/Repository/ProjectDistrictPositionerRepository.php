<?php

namespace Capco\AppBundle\Repository;

use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Entity\Project;
use Doctrine\ORM\EntityRepository;

class ProjectDistrictPositionerRepository extends EntityRepository
{
    public function deleteExistingPositionersForProject(string $projectId): void
    {
        $this->createQueryBuilder(alias: 'projectDistrictPositioner')
            ->delete(delete: ProjectDistrictPositioner::class, alias: 'p')
            ->where(predicates: 'p.project = :project')
            ->setParameter(key: 'project', value: $projectId)
            ->getQuery()
            ->execute()
        ;
    }

    public function remove(ProjectDistrictPositioner $positioner): void
    {
        $this->createQueryBuilder(alias: 'projectDistrictPositioner')
            ->delete(delete: ProjectDistrictPositioner::class, alias: 'p')
            ->where(predicates: 'p = :positioner')
            ->setParameter(key: 'positioner', value: $positioner)
            ->getQuery()
            ->execute()
        ;

        $this->recomputePositions(project: $positioner->getProject());
    }

    public function add(array $projectDistrictPositioners): void
    {
        $this->createQueryBuilder(alias: 'projectDistrictPositioner')
            ->add(dqlPartName: 'insert', dqlPart: 'INSERT INTO ' . ProjectDistrictPositioner::class . ' (id, project_id, district_id, position, created_at, updated_at) VALUES (:id, :project_id, :district_id, :position, :created_at, :updated_at)')
            ->setParameter(key: 'id', value: $projectDistrictPositioners['id'])
            ->setParameter(key: 'project_id', value: $projectDistrictPositioners['project_id'])
            ->setParameter(key: 'district_id', value: $projectDistrictPositioners['district_id'])
            ->setParameter(key: 'position', value: $projectDistrictPositioners['position'])
            ->setParameter(key: 'created_at', value: $projectDistrictPositioners['created_at'])
            ->getQuery()
            ->execute()
        ;
    }

    public function recomputePositions(Project $project): void
    {
        $remainingPositioners = $this->createQueryBuilder(alias: 'projectDistrictPositioner')
            ->leftJoin(join: 'projectDistrictPositioner.project', alias: 'project')
            ->where(predicates: 'project.id = :projectId')
            ->orderBy(sort: 'projectDistrictPositioner.position', order: 'ASC')
            ->setParameter(key: 'projectId', value: $project->getId())
            ->getQuery()
            ->getResult()
        ;

        foreach ($remainingPositioners as $key => $positioner) {
            $positioner->setPosition($key + 1);

            $this->_em->persist(entity: $positioner);
        }
    }

    public function getNextAvailablePosition(Project $project): int
    {
        $lastPositioner = $this->createQueryBuilder(alias: 'projectDistrictPositioner')
            ->leftJoin(join: 'projectDistrictPositioner.project', alias: 'project')
            ->where(predicates: 'project.id = :projectId')
            ->orderBy(sort: 'projectDistrictPositioner.position', order: 'DESC')
            ->setParameter(key: 'projectId', value: $project->getId())
            ->setMaxResults(maxResults: 1)
            ->getQuery()
            ->getOneOrNullResult()
        ;

        return $lastPositioner ? $lastPositioner->getPosition() + 1 : 1;
    }
}
