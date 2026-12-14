<?php

declare(strict_types=1);

// Save or restore test snapshots inside the application container, without a task runner.
require __DIR__ . '/../../vendor/autoload.php';

use Symfony\Component\Process\Process;

/** @param null|array<string, mixed> $data */
function elasticsearchCurl(string $method, string $path, ?array $data = null, bool $allowNotFound = false): string
{
    $command = ['curl', '-fsS', '-X', $method, 'http://elasticsearch:9200' . $path];
    if (null !== $data) {
        $command = [...$command, '-H', 'Content-Type: application/json', '--data', json_encode(value: $data, flags: JSON_THROW_ON_ERROR)];
    }
    $process = new Process(command: $command);
    $process->setTimeout(timeout: null);
    $process->run();
    if ($process->isSuccessful()) {
        return $process->getOutput();
    }
    if ($allowNotFound && 22 === $process->getExitCode() && str_contains(haystack: $process->getErrorOutput(), needle: 'returned error: 404')) {
        return '';
    }

    throw new RuntimeException(message: $process->getErrorOutput() ?: 'The Elasticsearch request failed.');
}

function saveEsSnapshot(): void
{
    $shared = \in_array(needle: '--shared', haystack: $GLOBALS['argv'], strict: true);
    $location = $shared ? '/usr/share/elasticsearch/ci-snapshots' : 'var';
    $indices = $shared ? 'capco_*,analytics_test' : 'capco';

    elasticsearchCurl(method: 'PUT', path: '/_snapshot/repository_qa', data: [
        'type' => 'fs',
        'settings' => ['location' => $location],
    ]);

    if (!$shared) {
        elasticsearchCurl(method: 'DELETE', path: '/_snapshot/repository_qa/snap_qa', allowNotFound: true);
    }

    $snapshot = json_decode(json: elasticsearchCurl(method: 'PUT', path: '/_snapshot/repository_qa/snap_qa?wait_for_completion=true', data: [
        'indices' => $indices,
        'include_global_state' => false,
        'feature_states' => ['none'],
    ]), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR)['snapshot'];

    if ('SUCCESS' !== $snapshot['state'] || ($shared && !\in_array(needle: 'analytics_test', haystack: $snapshot['indices'], strict: true))) {
        throw new RuntimeException(message: 'The Elasticsearch test snapshot is incomplete.');
    }
}

function restoreEsSnapshot(bool $confirm, string $recoveryTask): void
{
    if (!$confirm) {
        throw new InvalidArgumentException(message: 'Elasticsearch restoration is destructive; pass --confirm.');
    }

    $shared = \in_array(needle: '--shared', haystack: $GLOBALS['argv'], strict: true);
    $timed = static function (string $label, callable $operation) use ($shared): mixed {
        $startedAt = microtime(as_float: true);
        $result = $operation();

        if ($shared) {
            printf("CI_RESTORE_TIMING %s_ms=%d\n", $label, (int) round(num: (microtime(as_float: true) - $startedAt) * 1000));
        }

        return $result;
    };

    if ($shared) {
        $timed(label: 'es_register_repository', operation: static fn (): string => elasticsearchCurl(method: 'PUT', path: '/_snapshot/repository_qa', data: [
            'type' => 'fs',
            'settings' => ['location' => '/usr/share/elasticsearch/ci-snapshots', 'readonly' => true],
        ]));
    }

    $snapshotResponse = $timed(label: 'es_read_snapshot', operation: static fn (): string => elasticsearchCurl(method: 'GET', path: '/_snapshot/repository_qa/snap_qa?pretty', allowNotFound: true));
    if ('' === $snapshotResponse) {
        throw new RuntimeException(message: sprintf('The Elasticsearch test snapshot is missing. Run %s first.', $recoveryTask));
    }

    $snapshot = json_decode(json: (string) $snapshotResponse, associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);
    $snapshots = $snapshot['snapshots'] ?? null;
    if (!\is_array(value: $snapshots) || !\is_array(value: $snapshots[0] ?? null)) {
        throw new RuntimeException(message: sprintf('The Elasticsearch test snapshot is missing or empty. Run %s first.', $recoveryTask));
    }

    $snapshotIndices = $snapshots[0]['indices'] ?? null;
    if (!\is_array(value: $snapshotIndices)) {
        throw new RuntimeException(message: 'The Elasticsearch test snapshot does not contain any indices.');
    }

    $indices = array_values(array: array_filter(
        array: $snapshotIndices,
        callback: static fn (mixed $index): bool => \is_string(value: $index) && str_starts_with(haystack: $index, needle: 'capco_'),
    ));

    if ([] === $indices) {
        throw new RuntimeException(message: 'Could not identify the Elasticsearch index in snap_qa.');
    }

    if ($shared && !\in_array(needle: 'analytics_test', haystack: $snapshotIndices, strict: true)) {
        throw new RuntimeException(message: 'The shared Elasticsearch snapshot does not contain analytics_test.');
    }

    sort(array: $indices);
    $restoredIndex = end(array: $indices);
    $restorePrefix = $shared ? 'capco_restore_' . date(format: 'YmdHis') . '_' : '';
    if (!$shared) {
        $timed(label: 'es_close_index', operation: static fn (): string => elasticsearchCurl(method: 'POST', path: '/capco/_close'));
    }

    $restoreOptions = [
        'indices' => $shared ? $restoredIndex . ',analytics_test' : $restoredIndex,
        'ignore_unavailable' => !$shared,
        'include_global_state' => false,
        'include_aliases' => !$shared,
        'feature_states' => ['none'],
    ];
    if ($shared) {
        $restoreOptions['rename_pattern'] = '^capco_(.+)$';
        $restoreOptions['rename_replacement'] = $restorePrefix . 'capco_$1';

        $existingIndices = json_decode(json: (string) $timed(label: 'es_list_indices', operation: static fn (): string => elasticsearchCurl(method: 'GET', path: '/_cat/indices?format=json&h=index')), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);

        foreach ($existingIndices as $entry) {
            $index = $entry['index'] ?? null;

            if (!\is_string(value: $index)
                || (!str_starts_with(haystack: $index, needle: 'capco_')
                    && !str_starts_with(haystack: $index, needle: 'capco_restore_')
                    && !str_starts_with(haystack: $index, needle: 'castor_restore_')
                    && 'analytics_test' !== $index)
            ) {
                continue;
            }

            $timed(label: 'es_delete_index', operation: static fn (): string => elasticsearchCurl(method: 'DELETE', path: '/' . rawurlencode(string: $index)));
        }
    }

    $restored = json_decode(json: (string) $timed(label: 'es_restore_snapshot', operation: static fn (): string => elasticsearchCurl(method: 'POST', path: '/_snapshot/repository_qa/snap_qa/_restore?wait_for_completion=true', data: $restoreOptions)), associative: true, depth: 512, flags: \JSON_THROW_ON_ERROR);

    if (0 !== $restored['snapshot']['shards']['failed']) {
        throw new RuntimeException(message: 'The Elasticsearch snapshot restoration failed.');
    }

    if (!$shared) {
        $timed(label: 'es_open_index', operation: static fn (): string => elasticsearchCurl(method: 'POST', path: '/capco/_open'));
    }

    $targetIndex = $shared ? $restorePrefix . $restoredIndex : $restoredIndex;
    $timed(label: 'es_update_aliases', operation: static fn (): string => elasticsearchCurl(method: 'POST', path: '/_aliases', data: [
        'actions' => [
            ['remove' => ['index' => '*', 'alias' => 'capco_indexing']],
            ['remove' => ['index' => '*', 'alias' => 'capco']],
            ['add' => ['index' => $targetIndex, 'alias' => 'capco_indexing', 'is_write_index' => true]],
            ['add' => ['index' => $targetIndex, 'alias' => 'capco', 'is_write_index' => true]],
        ],
    ]));
}

try {
    match ($argv[1] ?? '') {
        'save' => saveEsSnapshot(),
        'restore' => restoreEsSnapshot(confirm: \in_array(needle: '--confirm', haystack: $argv, strict: true), recoveryTask: 'php scripts/qa/elasticsearch-snapshot.php save (with --shared in CI)'),
        default => throw new InvalidArgumentException(message: 'Usage: elasticsearch-snapshot.php save|restore [--shared] [--confirm]'),
    };
} catch (Throwable $error) {
    fwrite(stream: STDERR, data: $error->getMessage() . "\n");

    exit(1);
}
