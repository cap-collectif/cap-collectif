<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\UserGroupsFilePathResolver;
use Capco\AppBundle\Command\Service\UserGroupsExporter;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

class ExportUserGroupsCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    public const EXPORT_FOLDER = 'user-groups/';

    private const CAPCO_EXPORT_USER_GROUPS = 'capco:export:user-groups';
    private string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly Stopwatch $stopwatch,
        private readonly UserGroupsExporter $userGroupsExporter,
        private readonly UserGroupsFilePathResolver $userGroupsFilePathResolver,
        string $projectRootDir
    ) {
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $style->note(message: 'Starting the export.');
        $this->stopwatch->start(name: 'export_user_groups');
        $this->userGroupsExporter->initializeStyle(style: $style);
        $this->userGroupsExporter->exportUserGroups(delimiter: $input->getOption(name: 'delimiter'));

        $this->executeSnapshot(
            input: $input,
            output: $output,
            id: self::EXPORT_FOLDER . $this->userGroupsFilePathResolver->getFileName()
        );

        $this->stopwatch->stop(name: 'export_user_groups');

        $monitoreMemoryAndTime = $this->stopwatch
            ->getEvent(name: 'export_user_groups')
            ->__toString()
        ;

        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_USER_GROUPS,
            $monitoreMemoryAndTime
        ));

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setName(name: self::CAPCO_EXPORT_USER_GROUPS)
            ->setDescription(description: 'Export user groups')
        ;
    }
}
