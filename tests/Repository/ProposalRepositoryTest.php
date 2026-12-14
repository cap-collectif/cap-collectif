<?php

namespace Capco\Tests\Repository;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Repository\ProposalRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Constrains the repository query shape to guarantee that an email token cannot return a form-wide list.
 */
final class ProposalRepositoryTest extends TestCase
{
    public function testEmailTokenReturnsAtMostOneDeterministicallyOrderedProposal(): void
    {
        $form = new ProposalForm();
        $proposal = new Proposal();
        $query = $this->createMock(AbstractQuery::class);
        $query->expects(self::once())->method('getOneOrNullResult')->willReturn($proposal);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('select')->willReturnSelf();
        $queryBuilder->method('from')->willReturnSelf();
        $queryBuilder->method('andWhere')->willReturnSelf();
        $queryBuilder->method('setParameter')->willReturnSelf();
        $queryBuilder->expects(self::exactly(2))->method('orderBy')->withConsecutive(['proposal.id', 'ASC'], ['proposal.createdAt', 'ASC'])->willReturnSelf();
        $queryBuilder->expects(self::once())->method('addOrderBy')->with('proposal.id', 'ASC')->willReturnSelf();
        $queryBuilder->expects(self::once())->method('setMaxResults')->with(1)->willReturnSelf();
        $queryBuilder->expects(self::once())->method('getQuery')->willReturn($query);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('createQueryBuilder')->willReturn($queryBuilder);

        $repository = new ProposalRepository(em: $entityManager, class: new ClassMetadata(entityName: Proposal::class));

        self::assertSame($proposal, $repository->getUnpublishedByFormAndEmailToken(form: $form, emailToken: 'shared-token'));
    }
}
