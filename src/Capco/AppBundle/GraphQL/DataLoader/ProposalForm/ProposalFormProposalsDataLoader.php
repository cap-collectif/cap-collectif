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
            $this->all(...),
            $promiseFactory,
            $logger,
            $cache,
            $cachePrefix,
            $cacheTtl,
            $debug,
            $collector,
            $stopwatch,
            $enableCache
        );
    }

    public function invalidate(ProposalForm $form): void
    {
        $this->cache->invalidateTags([$form->getId()]);
    }

    public function all(array $keys)
    {
        if ($this->debug && $this->enableCache) {
            $this->logger->info(
                __METHOD__
                    . 'called for keys : '
                    . var_export(
                        array_map(fn ($key) => $this->serializeKey($key), $keys),
                        true
                    )
            );
        }

        $connections = [];

        foreach ($keys as $key) {
            $connections[] = $this->resolve(
                $key['form'],
                $key['args'],
                $key['viewer'] ?? null,
                $key['request']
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
                    ->getParticipant($args->offsetGet('participantToken'))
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
            $args->offsetGet('term'),
            $args->offsetGet('includeUnpublished'),
            $args->offsetGet('author'),
            $args->offsetGet('affiliations'),
            $args->offsetGet('orderBy'),
            $args->offsetGet('step'),
            $args->offsetGet('state'),
            $args->offsetGet('district'),
            $args->offsetGet('theme'),
            $args->offsetGet('userType'),
            $args->offsetGet('category'),
            $args->offsetGet('status'),
            $args->offsetGet('progressStatus'),
            $args->offsetGet('trashedStatus'),
            $args->offsetGet('includeDraft'),
            $args->offsetGet('excludeViewerVotes'),
            $args->offsetGet('analysts'),
            $args->offsetGet('participantToken'),
        ];
        $emptyConnection = ConnectionBuilder::empty(['fusionCount' => 0]);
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
                $participant = $this->getParticipant($participantToken);

                if (!$participant) {
                    return $emptyConnection;
                }

                $paginator = new Paginator(function (int $offset, int $limit) use (
                    $form,
                    $direction,
                    $field,
                    $participant,
                    &$totalCount
                ) {
                    $totalCount = $this->proposalRepo->countProposalsByFormAndParticipant($form, $participant);

                    return $this->proposalRepo
                        ->getProposalsByFormAndParticipant(
                            $form,
                            $participant,
                            $offset,
                            $limit,
                            $field,
                            $direction
                        )
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                });

                $connection = $paginator->auto($args, $totalCount);
                if (!$connection instanceof ConnectionInterface) {
                    throw new \RuntimeException('Expected participant proposals pagination to return a connection.');
                }
                $connection->setTotalCount($totalCount);
                $connection->{'fusionCount'} = $this->getFusionsCount($form);

                return $connection;
            }
            // If viewer is asking for proposals of someone else we return an empty connection
            if ($author && $viewer->getId() !== $author) {
                if (!$viewer->isAdmin()) {
                    return $emptyConnection;
                }
                $filters['author'] = $args->offsetGet('author');
            } elseif (!$viewer->isAdmin() && (!$organization || !$viewer->isMemberOfOrganization($organization))) {
                $filters['restrictedViewerId'] = $viewer->getId();
            }
        } elseif ($author) {
            $filters['author'] = $author;
        }

        if ($affiliations) {
            if (\in_array(ProposalAffiliations::OWNER, $affiliations, true)) {
                $filters['author'] = $viewer->getId();
            } elseif (\in_array(ProposalAffiliations::EVALUER, $affiliations, true)) {
                $paginator = new Paginator(function (int $offset, int $limit) use (
                    $form,
                    $direction,
                    $field,
                    $viewer,
                    &$totalCount
                ) {
                    $totalCount
                        = $viewer instanceof User
                            ? $this->proposalRepo->countProposalsByFormAndEvaluer($form, $viewer)
                            : $totalCount;

                    return $this->proposalRepo
                        ->getProposalsByFormAndEvaluer(
                            $form,
                            $viewer,
                            $offset,
                            $limit,
                            $field,
                            $direction
                        )
                        ->getIterator()
                        ->getArrayCopy()
                    ;
                });

                $connection = $paginator->auto($args, $totalCount);
                $connection->setTotalCount($totalCount);
                $connection->{'fusionCount'} = $this->getFusionsCount($form);

                return $connection;
            }
        }

        $orders = array_map(fn ($order) => ProposalSearch::findOrderFromFieldAndDirection($order['field'], $order['direction']), $ordersBy);

        $paginator = new ElasticsearchPaginator(function (?string $cursor, int $limit) use (
            $form,
            $orders,
            $viewer,
            $term,
            $request,
            $filters
        ) {
            $filters['proposalForm'] = $form->getId();
            $filters['collectStep'] = $form->getStep()->getId();
            $seed = Search::generateSeed($request, $viewer);

            return $this->proposalSearch->searchProposals(
                $limit,
                $filters,
                $seed,
                $cursor,
                $term,
                $orders
            );
        });

        $connection = $paginator->auto($args);
        $connection->{'fusionCount'} = $this->getFusionsCount($form);

        return $connection;
    }

    private function getParticipant(?string $participantToken): ?Participant
    {
        if (!$participantToken) {
            return null;
        }

        try {
            return $this->participantHelper->getParticipantByToken($participantToken);
        } catch (ParticipantNotFoundException) {
            return null;
        }
    }

    private function getFusionsCount(ProposalForm $form): int
    {
        if (!$this->enableCache) {
            return $this->proposalRepo->countFusionsByProposalForm($form);
        }

        $cacheItem = $this->cache->getItem(
            'ProposalFormProposalsDataLoader-getFusionsCount-' . $form->getId()
        );
        if (!$cacheItem->isHit()) {
            $value = $this->proposalRepo->countFusionsByProposalForm($form);
            $cacheItem->set($value)->expiresAfter(self::CACHE_TIME_FUSION_COUNT);
            $this->cache->save($cacheItem);
        }

        return $cacheItem->get();
    }
}
