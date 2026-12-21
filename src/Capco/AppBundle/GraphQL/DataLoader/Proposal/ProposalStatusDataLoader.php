<?php

namespace Capco\AppBundle\GraphQL\DataLoader\Proposal;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Stopwatch\Stopwatch;

class ProposalStatusDataLoader extends BatchDataLoader
{
    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisCache $cache,
        LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache
    ) {
        parent::__construct(
            batchFunction: $this->all(...),
            promiseFactory: $promiseFactory,
            logger: $logger,
            cache: $cache,
            cachePrefix: $cachePrefix,
            cacheTtl: $cacheTtl,
            debug: $debug,
            collector: $collector,
            stopwatch: $stopwatch,
            enableCache: $enableCache
        );
    }

    public function invalidate(Proposal $proposal): void
    {
        // TODO
        $this->invalidateAll();
    }

    public function all(array $keys)
    {
        if ($this->debug) {
            $mappedKeys = [];

            foreach ($keys as $index => $key) {
                $mappedKeys[$index] = $this->serializeKey(key: $key);
            }

            $this->logger->info(
                message: __METHOD__
                    . 'called for keys : '
                    . var_export(
                        value: $mappedKeys,
                        return: true
                    )
            );
        }

        $batch = false;

        if ($batch) {
            $statuses = $this->resolveBatch();
        } else {
            $statuses = $this->resolveWithoutBatch(keys: $keys);
        }

        return $this->getPromiseAdapter()->createAll($statuses);
    }

    protected function serializeKey($key): array
    {
        // the context is only useful when the disable_acl key is passed, so we can ignore request and request_file when serializing the key
        // see https://github.com/cap-collectif/platform/issues/16661 for more infos
        /** * @var \ArrayObject $context  */
        $context = $key['context'];
        $filteredKeys = ['request', 'request_files'];
        foreach ($filteredKeys as $filteredKey) {
            if ($context->offsetExists($filteredKey)) {
                $context->offsetUnset($filteredKey);
            }
        }

        return [
            'proposalId' => $key['proposal']->getId(),
            'args' => $key['args']->getArrayCopy(),
            'context' => $context,
        ];
    }

    /**
     * @return array{}
     */
    private function resolveBatch(): array
    {
        // TODO
        return [];
    }

    /**
     * @return list<null|Status>
     */
    private function resolveWithoutBatch(array $keys): array
    {
        $statuses = [];
        foreach ($keys as $key) {
            $statuses[] = $this->resolve(
                proposal: $key['proposal'],
                args: $key['args'],
                viewer: $key['viewer'],
                context: $key['context']
            );
        }

        return $statuses;
    }

    private function resolve(
        Proposal $proposal,
        Argument $args,
        $viewer,
        \ArrayObject $context
    ): ?Status {
        if ($args->offsetGet(offset: 'step')) {
            $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $args->offsetGet(offset: 'step'), userOrAnon: $viewer, context: $context);

            if (!$step) {
                $this->logger->error(
                    message: sprintf("step with id '%s' not found", $args->offsetGet(offset: 'step')),
                    context: [
                        'method' => __METHOD__,
                    ]
                );

                return null;
            }
            if ($step instanceof SelectionStep) {
                return self::resolveSelectionStep(step: $step, proposal: $proposal);
            }
            if (!$step instanceof CollectStep) {
                $this->logger->error(
                    message: __METHOD__
                        . 'step '
                        . $step->getId()
                        . ' is neither a SelectionStep nor a CollectStep'
                );

                return null;
            }
        }

        return $proposal->getStatus();
    }

    /**
     * If the step if a selection step, we use the status of the selection.
     */
    private static function resolveSelectionStep(AbstractStep $step, Proposal $proposal): ?Status
    {
        foreach ($proposal->getSelections() as $selection) {
            if ($selection->getStep()->getId() === $step->getId()) {
                return $selection->getStatus();
            }
        }

        return $proposal->getStatus();
    }
}
