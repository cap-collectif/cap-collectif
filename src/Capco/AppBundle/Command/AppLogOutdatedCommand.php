<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Entity\AppLog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class AppLogOutdatedCommand extends Command
{
    private const BATCH_SIZE = 1000;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:app-log:outdated')
            ->setDescription(description: 'Remove outdated app logs')
            ->addOption(
                name: 'date',
                shortcut: 'd',
                mode: InputArgument::OPTIONAL,
                description: 'set this option to specify an outdated date with Y-m-d format'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dateOption = $input->getOption(name: 'date');

        $dateLimit = (new \DateTime())->modify(modifier: '-6 months');

        if (false !== \DateTime::createFromFormat(format: 'Y-m-d', datetime: $dateOption)) {
            throw new \RuntimeException(message: 'The date option must be a valid date format : Y-m-d');
        }

        $totalLogs = (int) $this->em->createQueryBuilder()
            ->select(select: 'COUNT(l.id)')
            ->from(from: AppLog::class, alias: 'l')
            ->where(predicates: 'l.createdAt <= :dateLimit')
            ->setParameter(key: ':dateLimit', value: $dateLimit)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        $output->writeln(messages: sprintf('%s logs to delete have been found', $totalLogs));

        $progress = new ProgressBar(output: $output, max: $totalLogs);
        $progress->start();

        $deletedLogCount = 0;

        do {
            $queryBuilder = $this->em->createQueryBuilder();
            $queryBuilder->select(select: 'l.id')
                ->from(from: AppLog::class, alias: 'l')
                ->where(predicates: 'l.createdAt <= :dateLimit')
                ->setParameter(key: ':dateLimit', value: $dateLimit)
                ->setMaxResults(maxResults: self::BATCH_SIZE)
            ;

            $ids = $queryBuilder->getQuery()->getScalarResult();

            $logToDeleteCount = \count(value: $ids);

            if ($logToDeleteCount > 0) {
                $this->em->createQueryBuilder()
                    ->delete(delete: AppLog::class, alias: 'l')
                    ->where(predicates: 'l.id IN (:ids)')
                    ->setParameter(key: ':ids', value: array_column(array: $ids, column_key: 'id'))
                    ->getQuery()
                    ->execute()
                ;

                $deletedLogCount += $logToDeleteCount;

                $progress->advance(step: $logToDeleteCount);

                $this->em->clear();
            }
        } while ($logToDeleteCount > 0);

        $progress->finish();

        $output->writeln(messages: sprintf('The logs (%s) prior to the date %s have been deleted.', $deletedLogCount, $dateLimit->format(format: 'Y-m-d')));

        return 0;
    }
}
