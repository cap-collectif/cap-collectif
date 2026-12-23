<?php

declare(strict_types=1);

use Capco\AppBundle\DataFixtures\ORM\PlatformFixtures;
use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\AnalysisConfigurationProcess;

return (static function (): Generator {
    yield 'analysisConfigurationProcess1' => static function (PlatformFixtures $fixtures): Generator {
        $analysisConfigurationProcess = new AnalysisConfigurationProcess();

        yield $analysisConfigurationProcess;
        $analysisConfigurationProcess->setId(id: 'analysisConfigurationProcess1');
        $analysisConfigurationProcess->setCreatedAt(createdAt: new DateTime(datetime: '2024-06-01 11:00:00'));
        $analysisConfigurationProcess->setAnalysisConfiguration(analysisConfiguration: $fixtures->getReference(name: 'analysisConfiguration1', class: AnalysisConfiguration::class));
    };

    yield 'analysisConfigurationProcess2' => static function (PlatformFixtures $fixtures): Generator {
        $analysisConfigurationProcess = new AnalysisConfigurationProcess();

        yield $analysisConfigurationProcess;
        $analysisConfigurationProcess->setId(id: 'analysisConfigurationProcess2');
        $analysisConfigurationProcess->setCreatedAt(createdAt: new DateTime(datetime: '2024-06-01 11:00:00'));
        $analysisConfigurationProcess->setAnalysisConfiguration(analysisConfiguration: $fixtures->getReference(name: 'analysisConfiguration1', class: AnalysisConfiguration::class));
    };
})();
