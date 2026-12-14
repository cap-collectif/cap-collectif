<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Repository\AbstractResponseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class FixMalformedResponsesCommand extends Command
{
    public function __construct(
        ?string $name,
        private readonly EntityManagerInterface $manager,
        private readonly AbstractResponseRepository $abstractResponseRepository
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setDescription(description: 'Fix malformed questionnaire responses.');
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $responses = $this->abstractResponseRepository
            ->createQueryBuilder(alias: 'r')
            ->getQuery()
            ->getArrayResult()
        ;
        $count = 0;
        foreach ($responses as $response) {
            $value = $response['value'];
            if (!\is_array(value: $value) && str_contains(haystack: (string) $value, needle: '\\\\')) {
                ++$count;
                $value = str_replace(search: '\\\\', replace: '\\', subject: (string) $value);
                if (json_decode(json: $value)) {
                    $value = json_encode(value: json_decode(json: $value));
                }
                $this->manager
                    ->getConnection()
                    ->executeStatement(sql: 'UPDATE response SET value = ? where id = ?', params: [
                        $value,
                        $response['id'],
                    ])
                ;
            }
        }

        $this->manager->flush();

        $output->writeln(messages: $count . ' responses successfully fixed.');

        return 0;
    }
}
