<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\Indexer;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Yaml\Yaml;

class CheckMappingCommand extends Command
{
    public function __construct(
        private readonly Indexer $indexer,
        private readonly string $kernelProjectDir
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:es:mapping')->setDescription(description: 'Check if the mapping is up to date.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $io->title(message: 'Elasticsearch Mapping Comparator');
        $io->text(message: "<info>Let's see if an index already exists...</info>");
        if (!$this->indexer->getIndex()->exists()) {
            $io->caution(message: 'There is no indexes to check.');

            return 0;
        }
        $io->success(message: 'It does ! Index name: ' . $this->indexer->getIndex()->getName());
        $io->section(message: 'Compare ES mapping with locale one :');
        $mapping = Yaml::parse(
            input: file_get_contents(filename: $this->kernelProjectDir . '/Capco/AppBundle/Elasticsearch/mapping.yaml')
        );
        $mappingProperties = $mapping['mappings']['properties'];
        $indexMapping = $this->indexer->getIndex()->getMapping()['properties'];

        if ($this->compareMappings(firstMapping: $mappingProperties, secondMapping: $indexMapping)) {
            $io->text(message: '<comment>Changes detected !</comment>');

            return 1;
        }

        $io->success(message: 'No changes detected. Bye !');

        return -1;
    }

    private function compareMappings(array $firstMapping, array $secondMapping): bool
    {
        // We sort alphabetically both mappings array.
        $this->ksort_recursive(array: $firstMapping);
        $this->ksort_recursive(array: $secondMapping);
        // Encode arrays to strings and hash them.
        $firstMappingHash = hash(algo: 'md5', data: json_encode(value: $firstMapping));
        $secondMappingHash = hash(algo: 'md5', data: json_encode(value: $secondMapping));

        return $firstMappingHash !== $secondMappingHash;
    }

    private function ksort_recursive(array &$array): void
    {
        ksort(array: $array);
        foreach ($array as &$a) {
            \is_array(value: $a) && $this->ksort_recursive(array: $a);
        }
    }
}
