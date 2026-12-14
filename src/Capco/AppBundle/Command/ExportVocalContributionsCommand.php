<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\VocalContributionRepository;
use Capco\AppBundle\Service\VocalContributionFilenameResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

class ExportVocalContributionsCommand extends Command
{
    public function __construct(
        private readonly VocalContributionRepository $repository,
        private readonly MediaProvider $mediaProvider,
        private readonly VocalContributionFilenameResolver $filenameResolver,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(name: 'capco:export:voice-messages');
    }

    protected function configure(): void
    {
        $this
            ->setDescription(description: 'Export vocal contributions as a ZIP archive.')
            ->addOption(name: 'filePath', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'The destination archive path.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $filePath = $input->getOption(name: 'filePath');
        if (!\is_string(value: $filePath) || '' === $filePath) {
            $output->writeln(messages: '<error>The archive path is required.</error>');

            return Command::INVALID;
        }

        $filesystem = new Filesystem();
        $filesystem->mkdir(dirs: \dirname(path: $filePath));
        $zip = new \ZipArchive();
        if (true !== $zip->open(filename: $filePath, flags: \ZipArchive::CREATE | \ZipArchive::OVERWRITE)) {
            throw new \RuntimeException(message: 'Unable to create the vocal contributions archive.');
        }

        try {
            foreach ($this->repository->createQueryBuilder(alias: 'v')->getQuery()->toIterable() as $vocalContribution) {
                $sourcePath = $this->mediaProvider->getPrivateVoiceMessagePath(media: $vocalContribution->getMedia());
                if (!is_file(filename: $sourcePath) || !is_readable(filename: $sourcePath)) {
                    throw new \RuntimeException(message: sprintf('Vocal file is missing or unreadable: %s', $vocalContribution->getId()));
                }

                if (!$zip->addFile(filepath: $sourcePath, entryname: $this->filenameResolver->resolve(vocalContribution: $vocalContribution))) {
                    throw new \RuntimeException(message: sprintf('Unable to add vocal file: %s', $vocalContribution->getId()));
                }

                $this->entityManager->clear();
            }
            if (!$zip->close()) {
                throw new \RuntimeException(message: 'Unable to finalize the vocal contributions archive.');
            }
        } catch (\Throwable $exception) {
            try {
                $zip->close();
            } catch (\Throwable) {
            }
            $filesystem->remove(files: $filePath);

            throw $exception;
        }

        return Command::SUCCESS;
    }
}
