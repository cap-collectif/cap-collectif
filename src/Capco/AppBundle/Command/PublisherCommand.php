<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Repository\OfficialResponseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class PublisherCommand extends Command
{
    public function __construct(
        private readonly OfficialResponseRepository $officialResponseRepository,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:publisher')
            ->addOption(
                name: 'time',
                shortcut: null,
                mode: InputOption::VALUE_OPTIONAL,
                description: '/!\ Should be used for CI only /!\ .The relative time you want to publish.',
                default: 'now'
            )
            ->setDescription(description: 'Publish all official responses planned with past date.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        foreach ($this->getEntitiesToBePublished(input: $input) as $item) {
            $this->publish(item: $item, output: $output);
        }
        $this->entityManager->flush();

        return 0;
    }

    private function getEntitiesToBePublished(InputInterface $input): array
    {
        $dateTime = new \DateTime(datetime: $input->getOption(name: 'time'));
        $items = [];

        return array_merge($items, $this->officialResponseRepository->findPlanned(publishedAt: $dateTime));
    }

    private function publish($item, OutputInterface $output): void
    {
        if ($item instanceof OfficialResponse) {
            $item->publishNow();
            $this->log(output: $output, title: $item->getId(), type: 'OfficialResponse');
        }
    }

    private function log(OutputInterface $output, string $title, string $type): void
    {
        $output->writeln(messages: "<info>Publishing {$type} \"{$title}\"</info>");
    }
}
