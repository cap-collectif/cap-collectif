<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\UserArchive;
use Capco\AppBundle\Repository\UserArchiveRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

class DeleteUserArchiveCommand extends Command
{
    public function __construct(
        ?string $name,
        private readonly EntityManagerInterface $em,
        private readonly UserArchiveRepository $userArchiveRepository,
        private readonly Filesystem $filesystem,
        private readonly string $projectRootDir
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:user_archives:delete')->setDescription(
            description: 'Delete the archive datas requested by a user'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $currDate = new \DateTime();
        $dateToDelete = $currDate->modify(modifier: '-7 days');

        $output->writeln(messages: 'Retrieving archives ...');
        $archives = $this->userArchiveRepository->getArchivesToDelete(date: $dateToDelete);

        $output->writeln(messages: \count(value: $archives) . ' archives to delete.');
        $progress = new ProgressBar(output: $output, max: \count(value: $archives));

        $deleteDate = new \DateTime();

        foreach ($archives as $archive) {
            $archive->setDeletedAt($deleteDate);

            $this->removeArchiveFile(archive: $archive);
            $progress->advance();
        }

        $this->em->flush();

        $output->writeln(messages: 'Old users archives are deleted !');

        return 0;
    }

    protected function removeArchiveFile(UserArchive $archive)
    {
        $zipFile = $this->projectRootDir . '/public/export/' . $archive->getPath();
        if ($this->filesystem->exists(files: $zipFile)) {
            $this->filesystem->remove(files: $zipFile);
        }
    }
}
