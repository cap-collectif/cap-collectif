<?php

namespace Capco\Tests\Command;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\Tests\FeatureFlags\FeatureFlagsAwareTest;
use Capco\Tests\FeatureFlags\FeatureFlagsTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

abstract class DatabaseCommandTestCase extends KernelTestCase implements FeatureFlagsAwareTest
{
    use FeatureFlagsTrait;

    protected EntityManagerInterface $entityManager;
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        self::bootKernel();

        $entityManager = self::getContainer()->get(id: 'doctrine')->getManager();
        \assert(assertion: $entityManager instanceof EntityManagerInterface);
        $this->entityManager = $entityManager;
        $this->entityManager->getConnection()->beginTransaction();

        $elasticsearchListener = self::getContainer()->get(id: ElasticsearchDoctrineListener::class);
        \assert(assertion: $elasticsearchListener instanceof ElasticsearchDoctrineListener);
        $this->entityManager
            ->getEventManager()
            ->removeEventListener(
                events: $elasticsearchListener->getSubscribedEvents(),
                listener: $elasticsearchListener
            )
        ;
        self::getContainer()->set(id: Indexer::class, service: $this->createMock(Indexer::class));

        $this->temporaryDirectory
            = sys_get_temp_dir() . '/capco-command-tests-' . bin2hex(string: random_bytes(length: 8));
        (new Filesystem())->mkdir(dirs: $this->temporaryDirectory);
    }

    protected function tearDown(): void
    {
        $connection = $this->entityManager->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->entityManager->clear();

        (new Filesystem())->remove(files: $this->temporaryDirectory);

        parent::tearDown();
    }

    protected function createCommandTester(string $commandName): CommandTester
    {
        $application = new Application(kernel: self::$kernel);

        return new CommandTester(command: $application->find(name: $commandName));
    }

    protected function writeTemporaryFile(string $filename, string $contents): string
    {
        $path = $this->temporaryDirectory . '/' . $filename;
        file_put_contents(filename: $path, data: $contents);

        return $path;
    }

    protected function temporaryFilePath(string $filename): string
    {
        return $this->temporaryDirectory . '/' . $filename;
    }
}
