<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\FilePathResolver\UsersFilePathResolver;
use Capco\AppBundle\Command\Service\UserExporter;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Exception\LocaleConfigurationException;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

class ExportUsersCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;
    final public const EXPORT_FOLDER = 'users/';

    private const CAPCO_EXPORT_USERS = 'capco:export:users';
    private readonly string $projectRootDir;

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        private readonly Stopwatch $stopwatch,
        private readonly UserExporter $userExporter,
        private readonly UsersFilePathResolver $usersFilePathResolver,
        string $projectRootDir
    ) {
        $this->projectRootDir = $projectRootDir;
        parent::__construct(exportUtils: $exportUtils);
    }

    /**
     * @throws LocaleConfigurationException
     */
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return 1;
        }

        $style->note(message: 'Starting the export.');
        $this->stopwatch->start(name: 'export_users');
        $this->userExporter->initializeStyle(style: $style);
        $this->userExporter->exportUsers(delimiter: $input->getOption(name: 'delimiter'));

        $this->executeSnapshot(
            input: $input,
            output: $output,
            id: self::EXPORT_FOLDER . $this->usersFilePathResolver->getFileName()
        );

        $this->stopwatch->stop(name: 'export_users');

        $monitoreMemoryAndTime = $this->stopwatch
            ->getEvent(name: 'export_users')
            ->__toString()
        ;

        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::CAPCO_EXPORT_USERS,
            $monitoreMemoryAndTime
        ));

        return 0;
    }

    public function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setName(name: self::CAPCO_EXPORT_USERS)
            ->setDescription(description: 'Export users')
        ;
    }
}
