<?php

namespace Capco\AppBundle\GraphQL\DataLoader\ProposalForm;

use Capco\AppBundle\Cache\RedisTagCache;
use Capco\AppBundle\DataCollector\GraphQLCollector;
use Capco\AppBundle\Elasticsearch\ElasticsearchPaginator;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Enum\ProposalAffiliations;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\DataLoader\BatchDataLoader;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Search\ProposalSearch;
use Capco\AppBundle\Search\Search;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use Overblog\GraphQLBundle\Relay\Connection\Paginator;
use Overblog\PromiseAdapter\PromiseAdapterInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Stopwatch\Stopwatch;

class ProposalFormProposalsDataLoader extends BatchDataLoader
{
    final public const CACHE_TIME_FUSION_COUNT = 480;

    public function __construct(
        PromiseAdapterInterface $promiseFactory,
        RedisTagCache $cache,
        LoggerInterface $logger,
        private readonly ProposalRepository $proposalRepo,
        private readonly ProposalSearch $proposalSearch,
        string $cachePrefix,
        int $cacheTtl,
        bool $debug,
        GraphQLCollector $collector,
        Stopwatch $stopwatch,
        bool $enableCache,
        private readonly ParticipantHelper $participantHelper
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

    public function invalidate(ProposalForm $form): void
    {
        $this->cache->invalidateTags([$form->getId()]);
    }

    public function all(array $keys)
    {
        if ($this->debug && $this->enableCache) {
            $mappedKeys = [];

            foreach ($keys as $index => $key2) {
                $mappedKeys[$index] = $this->serializeKey(key: $key2);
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

        $connections = [];

        foreach ($keys as $key) {
            $connections[] = $this->resolve(
                form: $key['form'],
                args: $key['args'],
                viewer: $key['viewer'] ?? null,
                request: $key['request']
            );
        }

        return $this->getPromiseAdapter()->createAll($connections);
    }

    protected function getCacheTag($key): array
    {
        return [$key['form']->getId()];
    }

    protected function serializeKey($key): array
    {
        $proposalForm = $key['form'];
        $viewer = $key['viewer'];
        $args = $key['args'];

        $cacheKey = [
            'form' => $proposalForm->getId(),
            'moderationVisibilityVersion' => 1,
            'args' => $args->getArrayCopy(),
            'viewerId' => $viewer ? $viewer->getId() : null,
            'viewerIsAdmin' => $viewer instanceof User && $viewer->isAdmin(),
        ];

        if (
            $args->offsetExists('affiliations')
            || (null !== $proposalForm->getStep() && $proposalForm->getStep()->isPrivate())
        ) {
            // we need viewer in cache key
            $cacheKey['viewerId'] = $viewer ? $viewer->getId() : null;
            $cacheKey['participantId'] = null;

            if (!$viewer instanceof User && $proposalForm->getStep()?->isPrivate()) {
                $cacheKey['participantId'] = $this
                    ->getParticipant(participantToken: $args->offsetGet('participantToken'))
                    ?->getId()
                ;
            }
        }

        return $cacheKey;
    }

    private function resolve(
        ProposalForm $form,
        Arg $args,
        $viewer,
        ?RequestStack $request
    ): ConnectionInterface {
        $totalCount = 0;
        $filters = [];
        [
            $term,
            $isExporting,
            $author,
            $affiliations,
            $ordersBy,
            $filters['step'],
            $filters['state'],
            $filters['district'],
            $filters['theme'],
            $filters['types'],
            $filters['category'],
            $filters['status'],
            $filters['progressStatus'],
            $filters['trashedStatus'],
            $filters['includeDraft'],
            $filters['excludeViewerVotes'],
            $filters['analysts'],
            $participantToken,
        ] = [
            $args->offsetGet(offset: 'term'),
            $args->offsetGet(offset: 'includeUnpublished'),
            $args->offsetGet(offset: 'author'),
            $args->offsetGet(offset: 'affiliations'),
            $args->offsetGet(offset: 'orderBy'),
            $args->offsetGet(offset: 'step'),
            $args->offsetGet(offset: 'state'),
            $args->offsetGet(offset: 'district'),
            $args->offsetGet(offset: 'theme'),
            $args->offsetGet(offset: 'userType'),
            $args->offsetGet(offset: 'category'),
            $args->offsetGet(offset: 'status'),
            $args->offsetGet(offset: 'progressStatus'),
            $args->offsetGet(offset: 'trashedStatus'),
            $args->offsetGet(offset: 'includeDraft'),
            $args->offsetGet(offset: 'excludeViewerVotes'),
            $args->offsetGet(offset: 'analysts'),
            $args->offsetGet(offset: 'participantToken'),
        ];
        $emptyConnection = ConnectionBuilder::empty(extraFields: ['fusionCount' => 0]);
        if (!$form->getStep()) {
            return $emptyConnection;
        }
        $filters['restrictedViewerId'] = null;
        if (true === $args->offsetGet(offset: 'excludePendingModeration')) {
            $filters['excludePendingModeration'] = true;
        }

        $organization = $form->getCreator() ? $form->getCreator()->getOrganization() : null;
        $direction = $ordersBy[0]['direction'] ?? 'DESC';
        $field = $ordersBy[0]['field'] ?? 'PUBLISHED_AT';

        /*
         * When a collect step is private, only the author
         * or an admin can see proposals inside.
         *
         * Except when exporting .csv files, in this case
         * everything is shown, because the admin should have
         * disable public export anyway.
         */
        if (!$isExporting && $form->getStep()->isPrivate()) {
            if (!$viewer instanceof User) {
                $participant = $this->getParticipant(participantToken: $participantToken);

                if (!$participant) {
                    return $emptyConnection;
                }

                $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                    $form,
                    $direction,
                    $field,
                    $participant,
                    &$totalCount
                ) {
                    $totalCount = $this->proposalRepo->countProposalsByFormAndParticipant(form: $form, participant: $participant);

                    return $this->proposalRepo
                        ->getProposalsByFormAndParticipant(
                            form: $form,
                            participant: $participant,
                            first: $offset,
                            offset: $limit,
                            field: $field,
                            direction: $direction
                        )
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                });

                $connection = $paginator->auto(args: $args, total: $totalCount);
                if (!$connection instanceof ConnectionInterface) {
                    throw new \RuntimeException(message: 'Expected participant proposals pagination to return a connection.');
                }
                $connection->setTotalCount(totalCount: $totalCount);
                $connection->{'fusionCount'} = $this->getFusionsCount(form: $form);

                return $connection;
            }
            // If viewer is asking for proposals of someone else we return an empty connection
            if ($author && $viewer->getId() !== $author) {
                if (!$viewer->isAdmin()) {
                    return $emptyConnection;
                }
                $filters['author'] = $args->offsetGet(offset: 'author');
            } elseif (!$viewer->isAdmin() && (!$organization || !$viewer->isMemberOfOrganization(organization: $organization))) {
                $filters['restrictedViewerId'] = $viewer->getId();
            }
        } elseif ($author) {
            $filters['author'] = $author;
        }

        if ($affiliations) {
            if (\in_array(needle: ProposalAffiliations::OWNER, haystack: $affiliations, strict: true)) {
                $filters['author'] = $viewer->getId();
            } elseif (\in_array(needle: ProposalAffiliations::EVALUER, haystack: $affiliations, strict: true)) {
                $paginator = new Paginator(fetcher: function (int $offset, int $limit) use (
                    $form,
                    $direction,
                    $field,
                    $viewer,
                    &$totalCount
                ) {
                    $totalCount
                        = $viewer instanceof User
                            ? $this->proposalRepo->countProposalsByFormAndEvaluer(form: $form, user: $viewer)
                            : $totalCount;

                    return $this->proposalRepo
                        ->getProposalsByFormAndEvaluer(
                            form: $form,
                            user: $viewer,
                            first: $offset,
                            offset: $limit,
                            field: $field,
                            direction: $direction
                        )
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                });

                $connection = $paginator->auto(args: $args, total: $totalCount);
                $connection->setTotalCount(totalCount: $totalCount);
                $connection->{'fusionCount'} = $this->getFusionsCount(form: $form);

                return $connection;
            }
        }

        $orders = [];

        foreach ($ordersBy as $key => $order) {
            $orders[$key] = ProposalSearch::findOrderFromFieldAndDirection(field: $order['field'], direction: $order['direction']);
        }

        $paginator = new ElasticsearchPaginator(fetcher: function (?string $cursor, int $limit) use (
            $form,
            $orders,
            $viewer,
            $term,
            $request,
            $filters
        ) {
            $filters['proposalForm'] = $form->getId();
            $filters['collectStep'] = $form->getStep()->getId();
            $seed = Search::generateSeed(requestStack: $request, viewer: $viewer);

            return $this->proposalSearch->searchProposals(
                limit: $limit,
                providedFilters: $filters,
                seed: $seed,
                cursor: $cursor,
                term: $term,
                orders: $orders
            );
        });

        $connection = $paginator->auto(args: $args);
        $connection->{'fusionCount'} = $this->getFusionsCount(form: $form);

        return $connection;
    }

    private function getParticipant(?string $participantToken): ?Participant
    {
        if (!$participantToken) {
            return null;
        }

        try {
            return $this->participantHelper->getParticipantByToken(token: $participantToken);
        } catch (ParticipantNotFoundException) {
            return null;
        }
    }

    private function getFusionsCount(ProposalForm $form): int
    {
        if (!$this->enableCache) {
            return $this->proposalRepo->countFusionsByProposalForm(form: $form);
        }

        $cacheItem = $this->cache->getItem(
            key: 'ProposalFormProposalsDataLoader-getFusionsCount-' . $form->getId()
        );
        if (!$cacheItem->isHit()) {
            $value = $this->proposalRepo->countFusionsByProposalForm(form: $form);
            $cacheItem->set(value: $value)->expiresAfter(time: self::CACHE_TIME_FUSION_COUNT);
            $this->cache->save(item: $cacheItem);
        }

        return $cacheItem->get();
    }
}
