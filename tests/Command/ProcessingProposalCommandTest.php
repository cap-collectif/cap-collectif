<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\AnalysisConfigurationProcess;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Reads the preloaded configuration after the command instead of reloading it to prove the
 * processed flag was persisted.
 */
class ProcessingProposalCommandTest extends DatabaseCommandTestCase
{
    public function testProcessesEligibleProposalDecisions(): void
    {
        $configuration = $this->entityManager
            ->getRepository(AnalysisConfiguration::class)
            ->find(id: 'analysisConfigurationIdf')
        ;
        self::assertInstanceOf(AnalysisConfiguration::class, $configuration);
        self::assertFalse($configuration->getEffectiveDateProcessed());

        $processRepository = $this->entityManager->getRepository(
            AnalysisConfigurationProcess::class
        );
        $initialProcessCount = $processRepository->count(criteria: [
            'analysisConfiguration' => $configuration,
        ]);

        $commandTester = $this->createCommandTester(commandName: 'capco:process_proposals');
        $commandTester->execute(input: [
            '--time' => '2021-01-01 03:00:00',
            '--message' => 'no',
        ]);

        self::assertSame(0, $commandTester->getStatusCode(), $commandTester->getDisplay());
        self::assertStringContainsString(
            '2 proposals have been processed.',
            $commandTester->getDisplay()
        );
        self::assertTrue($configuration->getEffectiveDateProcessed());

        $processes = $processRepository->findBy(criteria: [
            'analysisConfiguration' => $configuration,
        ]);
        self::assertCount($initialProcessCount + 1, $processes);

        $latestProcess = end(array: $processes);
        self::assertInstanceOf(AnalysisConfigurationProcess::class, $latestProcess);
        self::assertCount(2, $latestProcess->getDecisions());
    }
}
