<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\IndexBuilder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ConfirmationQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

class CleanIndexCommand extends Command
{
    private const DEFAULT_MAX_INDICES_KEPT = 3;
    private const ACTIONS = [
        'keep' => 'kept',
        'delete' => 'deleted',
    ];
    private const EMOJIS = [
        'ecoFriendly' => ' ♻️',
        'wasteBasket' => ' 🗑️',
    ];

    public function __construct(
        protected IndexBuilder $indexManager,
        private array $config
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName(name: 'capco:es:clean')
            ->setDescription(description: 'Clean old Indexes.')
            ->addArgument(
                name: 'numberOfIndicesKept',
                mode: InputArgument::OPTIONAL,
                description: 'set this argument to keep "n" index during the clean',
                default: self::DEFAULT_MAX_INDICES_KEPT
            )
            ->addOption(
                name: 'all',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to delete all indexes'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption(name: 'all')) {
            $job = Process::fromShellCommandline(
                command: sprintf('curl -sS -XDELETE http://%s:%s/_all', $this->config['host'], $this->config['port'])
            );
            echo $job->getCommandLine() . \PHP_EOL;
            $job->mustRun();

            return 0;
        }

        $numberOfIndicesKept = (int) $input->getArgument(name: 'numberOfIndicesKept');
        $io = new SymfonyStyle(input: $input, output: $output);

        if (0 === $numberOfIndicesKept || 0 > $numberOfIndicesKept) {
            $io->warning(message: 'You must keep at least 1 index, Bye!');

            return 0;
        }

        if (1 === $numberOfIndicesKept) {
            $answer = $io->askQuestion(question: new ConfirmationQuestion(question: 'Do you want to keep only the last index up to date and LIVE?', default: false));
            if (!$answer) {
                $io->warning(message: 'Clean indices abort, Bye!');

                return 0;
            }
        }

        $io->note(message: 'By default during the clean of indices you will keep 3 last indices starting from the most recent one');
        $indices = $this->indexManager->cleanOldIndices(numberOfIndicesKept: $numberOfIndicesKept);

        if ([] === $indices) {
            $io->warning(message: 'Nothing to clean all is already up-to-date!');

            return 0;
        }

        [$indicesNamesDeleted, $indicesNamesKept] = $indices;

        $this->formatOutput(indices: $indicesNamesKept, io: $io);
        $this->formatOutput(indices: $indicesNamesDeleted, io: $io, action: self::ACTIONS['delete']);

        return 0;
    }

    private function formatOutput(array $indices, SymfonyStyle $io, string $action = self::ACTIONS['keep']): void
    {
        $countIndices = \count(value: $indices);
        $wordingAction = (self::ACTIONS['keep'] === $action) ? self::ACTIONS['keep'] : self::ACTIONS['delete'];
        $wordingIndices = ($countIndices > 1) ? ' indices' : ' index';
        $emoji = (self::ACTIONS['keep'] === $action) ? self::EMOJIS['ecoFriendly'] : self::EMOJIS['wasteBasket'];
        $color = (self::ACTIONS['keep'] === $action) ? 'green' : 'red';

        if (self::ACTIONS['keep'] === $action) {
            $io->block(messages: 'A TOTAL OF ' . $countIndices . $wordingIndices . ' were kept!', type: null, style: 'bg=' . $color);
            $io->block(messages: 'INDEX LIVE: ' . $indices[0], type: 'KEEP', style: 'bg=green', prefix: ' ', padding: true);
            --$countIndices;
            unset($indices[0]);
        }

        $mappedIndices = [];

        foreach ($indices as $key => $item) {
            $mappedIndices[$key] = 'Index: ' . $item;
        }

        $indices = $mappedIndices;
        if (0 !== $countIndices) {
            $io->block(
                messages: $countIndices . ' old' . $wordingIndices . ' has been ' . $wordingAction . $emoji,
                type: (self::ACTIONS['keep'] === $action) ? 'KEEP' : 'DELETE',
                style: 'bg=' . $color,
                prefix: ' ',
                padding: true
            );

            $io->block(
                messages: implode(separator: \PHP_EOL, array: $indices),
                type: null,
                style: 'bg=' . $color . ';options=bold',
                prefix: ' ',
                padding: true
            );
        }
    }
}
