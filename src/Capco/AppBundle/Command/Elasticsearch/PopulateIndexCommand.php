<?php

namespace Capco\AppBundle\Command\Elasticsearch;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Toggle\Manager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;

#[AsCommand(
    name: 'capco:es:populate',
    description: 'Populates the current Elasticsearch indexes'
)]
class PopulateIndexCommand extends Command
{
    public function __construct(
        private readonly Manager $toggleManager,
        private readonly Indexer $indexer,
        private readonly Stopwatch $stopwatch,
        private readonly GlobalIdResolver $globalIdResolver
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(name: 'type', mode: InputArgument::OPTIONAL, description: 'Populate only a specific type')
            ->addArgument(name: 'offset', mode: InputArgument::OPTIONAL, description: 'Populate from a specific offset', default: 0)
            ->addOption(name: 'id', shortcut: null, mode: InputOption::VALUE_REQUIRED, description: 'Synchronize one document by database ID, UUID or GraphQL Global ID, deleting it if absent or non-indexable (requires type; incompatible with offset)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return $this->indexer->withIndexingFiltersDisabled(operation: fn (): int => $this->populate(input: $input, output: $output));
    }

    private function populate(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);

        $type = $input->getArgument(name: 'type');
        $offset = $input->getArgument(name: 'offset');
        $id = $input->getOption(name: 'id');

        if (null !== $id && (null === $type || '' === trim(string: (string) $id) || 0 !== (int) $offset)) {
            $io->error(message: 'The --id option requires a type and a non-empty ID, and cannot be combined with an offset.');

            return Command::INVALID;
        }

        $classes = $type ? $this->indexer->getClassesToIndex() : [];
        if ($type && !isset($classes[$type])) {
            $io->error(message: sprintf('Unknown Elasticsearch type "%s". Available types: %s.', $type, implode(separator: ', ', array: array_keys(array: $classes))));

            return Command::INVALID;
        }

        if (!$this->toggleManager->isActive(name: Manager::indexation)) {
            $io->error(message: 'Please enable "indexation" feature to run this command');

            return Command::FAILURE;
        }

        $io->info(message: 'Start indexing Elasticsearch.');
        $io->text(message: sprintf('Current index: %s', $this->indexer->getIndex()->getName()));

        try {
            $this->stopwatch->start(name: 'populate');

            if (null !== $id) {
                $decodedId = GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $id);
                if (\is_array(value: $decodedId)) {
                    $object = $this->globalIdResolver->resolveGlobalIdForClass(decodedId: $decodedId, expectedClass: $classes[$type]);
                    $id = $decodedId['id'];
                    $this->indexer->indexResolvedObject(entityFQN: $classes[$type], identifier: $id, object: $object);
                } else {
                    $this->indexer->index(entityFQN: $classes[$type], identifier: $id);
                }

                $io->text(message: sprintf('Synchronizing %s with ID %s.', $type, $id));
            } elseif ($type) {
                $this->indexer->indexAllForType(type: $type, offset: $offset, output: $output, isCli: true);
            } else {
                $this->indexer->indexAll(output: $output, isCli: true);
            }

            $this->indexer->finishBulk(isCli: null === $id);
            $event = $this->stopwatch->stop(name: 'populate');

            $io->text(message: sprintf('Populate Elasticsearch duration: %ss', $event->getDuration() / 1000));
        } catch (\InvalidArgumentException $e) {
            $io->error(message: $e->getMessage());
            $this->stopwatch->stop(name: 'populate');

            return Command::INVALID;
        } catch (\RuntimeException $e) {
            $io->error(message: $e->getMessage());

            return Command::FAILURE;
        }

        $io->success(message: 'All the documents are LIVE!');

        return Command::SUCCESS;
    }
}
