<?php

declare(strict_types=1);

namespace Capco\AppBundle\MigrationHelper;

use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\Version\MigrationFactory;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class MigrationFactoryDecorator implements MigrationFactory
{
    public function __construct(
        private readonly MigrationFactory $migrationFactory,
        private readonly ContainerInterface $container
    ) {}

    public function createVersion(string $migrationClassName): AbstractMigration
    {
        $instance = $this->migrationFactory->createVersion(migrationClassName: $migrationClassName);

        if ($instance instanceof ContainerAwareInterface) {
            $instance->setContainer(container: $this->container);
        }

        return $instance;
    }
}
