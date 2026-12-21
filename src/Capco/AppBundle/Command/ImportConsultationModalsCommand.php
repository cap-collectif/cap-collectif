<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\OpinionModal;
use Capco\AppBundle\Helper\ConvertCsvToArray;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

class ImportConsultationModalsCommand extends Command
{
    public function __construct(
        private readonly ContainerInterface $container
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:import:consultation-modals-from-csv')
            ->setDescription(description: 'Import consultation modals from CSV file for consultation step')
            ->addArgument(
                name: 'filePath',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addArgument(
                name: 'step',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the slug of the consultation step you want to use'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $this->import(input: $input, output: $output);

        return 0;
    }

    protected function import(InputInterface $input, OutputInterface $output)
    {
        $em = $this->getContainer()
            ->get(id: 'doctrine')
            ->getManager()
        ;
        $step = $this->getContainer()
            ->get(id: ConsultationStepRepository::class)
            ->findOneBySlug($input->getArgument(name: 'step'))
        ;
        if (!\is_object(value: $step)) {
            throw new \InvalidArgumentException(message: 'Unknown step with slug ' . $input->getArgument(name: 'step'), code: 1);
        }

        $modals = $this->getModals(filePath: $input->getArgument(name: 'filePath'));
        foreach ($modals as $row) {
            $opinion = $this->getContainer()
                ->get(id: OpinionRepository::class)
                ->findOneBy([
                    'title' => $row['opinion'],
                    'step' => $step,
                ])
            ;

            if (!\is_object(value: $opinion)) {
                throw new \InvalidArgumentException(message: 'Unknown title: ' . $row['opinion'], code: 1);
            }

            $modal = new OpinionModal();
            $modal->setOpinion(opinion: $opinion);
            $modal->setTitle(title: $row['title']);
            $modal->setKey(key: $row['key']);
            $modal->setBefore(before: $row['before']);
            $modal->setAfter(after: $row['after']);

            $em->persist($modal);
            $em->flush();
        }
    }

    protected function getModals(string $filePath)
    {
        return $this->getContainer()
            ->get(id: ConvertCsvToArray::class)
            ->convert($filePath)
        ;
    }

    private function getContainer(): ContainerInterface
    {
        return $this->container;
    }
}
