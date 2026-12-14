<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Generator\DiffGenerator;
use Capco\AppBundle\Repository\OpinionModalRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class ComputeDiffCommand extends Command
{
    public function __construct(
        ?string $name,
        private readonly EntityManagerInterface $em,
        private readonly OpinionVersionRepository $opinionVersionRepository,
        private readonly OpinionModalRepository $modalRepository,
        private readonly DiffGenerator $diffGenerator
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:compute:diff')
            ->setDescription(description: 'Recalculate diff')
            ->addOption(
                name: 'force',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force the recompute on non empty diff'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $versions = $this->opinionVersionRepository->getAllIds();

        $progress = new ProgressBar(output: $output, max: \count(value: $versions));

        foreach ($versions as $versionId) {
            $version = $this->opinionVersionRepository->find(id: $versionId);
            if ('' === $version->getDiff() || $input->getOption(name: 'force')) {
                $this->diffGenerator->generate(entity: $version);
                $this->em->flush();
            }
            $progress->advance();
        }
        $progress->finish();

        $modals = $this->modalRepository->findAll();
        $progress = new ProgressBar(output: $output, max: \count(value: $modals));
        foreach ($modals as $modal) {
            $this->diffGenerator->generate(entity: $modal);
            $this->em->flush();
            $progress->advance();
        }
        $progress->finish();

        $output->writeln(messages: 'Computation completed');

        return 0;
    }
}
