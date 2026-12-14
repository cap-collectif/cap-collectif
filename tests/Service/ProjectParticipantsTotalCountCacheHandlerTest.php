<?php

namespace Capco\Tests\Service;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @internal
 *
 * @covers \Capco\AppBundle\Service\ProjectParticipantsTotalCountCacheHandler
 */
class ProjectParticipantsTotalCountCacheHandlerTest extends TestCase
{
    public function testInvalidatesTheProjectParticipantTotalCount(): void
    {
        $project = $this->createMock(Project::class);
        $project->method('getId')->willReturn('project1');

        $cache = $this->createMock(RedisCache::class);
        $cache
            ->expects($this->once())
            ->method('deleteItem')
            ->with('project_participants_totalCount_project1')
        ;

        $handler = new ProjectParticipantsTotalCountCacheHandler(
            cache: $cache,
            kernel: $this->createMock(KernelInterface::class)
        );

        $handler->invalidateTotalCount(project: $project);
    }
}
