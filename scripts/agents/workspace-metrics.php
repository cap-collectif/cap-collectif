<?php

// Measure the exact prepare workspace paths without following symbolic links.

declare(strict_types=1);

use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

require dirname(path: __DIR__, levels: 2) . '/vendor/autoload.php';

chdir(directory: dirname(path: __DIR__, levels: 2));

try {
    // CircleCI shares job and step definitions through more than 128 aliases.
    $config = Yaml::parseFile(filename: '.circleci/config.yml', maxAliasesForCollections: 1024);
    $paths = null;
    foreach ($config['jobs']['prepare']['steps'] as $step) {
        if (isset($step['persist_to_workspace'])) {
            $paths = $step['persist_to_workspace']['paths'];

            break;
        }
    }
    if (!\is_array(value: $paths) || !$paths) {
        throw new RuntimeException(message: 'The prepare workspace must declare explicit paths.');
    }

    $entries = [];
    $existing = [];
    foreach ($paths as $path) {
        // Keep measurements tied to literal paths inside the checkout.
        if (!\is_string(value: $path) || preg_match(pattern: '#(^/|(^|/)\.\.(/|$)|[\x00\r\n*?\[\]])#', subject: $path)) {
            throw new RuntimeException(message: 'Workspace measurements require literal relative paths.');
        }
        $present = file_exists(filename: $path) || is_link(filename: $path);
        $entries[$path] = ['path' => $path, 'present' => $present, 'apparent_bytes' => 0];
        if ($present) {
            $existing[] = $path;
        }
    }

    $total = 0;
    if ($existing) {
        // One invocation counts shared hard links once across all declared paths.
        $process = new Process(command: array_merge(['du', '--bytes', '--summarize', '--total', '--'], $existing));
        $process->setTimeout(timeout: 120)->mustRun();
        foreach (explode(separator: "\n", string: trim(string: $process->getOutput())) as $line) {
            [$bytes, $path] = explode(separator: "\t", string: $line, limit: 2);
            if ('total' === $path) {
                $total = (int) $bytes;
            } else {
                $entries[$path]['apparent_bytes'] = (int) $bytes;
            }
        }
    }

    $breakdown = [];
    foreach (['var', 'admin-next/.next'] as $path) {
        if (!is_dir(filename: $path) || is_link(filename: $path)) {
            continue;
        }
        $process = new Process(command: ['du', '--bytes', '--max-depth=2', '--', $path]);
        $process->setTimeout(timeout: 120)->mustRun();
        foreach (explode(separator: "\n", string: trim(string: $process->getOutput())) as $line) {
            [$bytes, $directory] = explode(separator: "\t", string: $line, limit: 2);
            $breakdown[] = ['path' => $directory, 'apparent_bytes' => (int) $bytes];
        }
    }

    $report = [
        'revision' => getenv('CIRCLE_SHA1') ?: null,
        'workflow_id' => getenv('CIRCLE_WORKFLOW_ID') ?: null,
        'job' => getenv('CIRCLE_JOB') ?: 'prepare',
        'measured_at' => gmdate(format: 'c'),
        'total_apparent_bytes' => $total,
        'paths' => array_values(array: $entries),
        // Breakdown entries overlap and must not be added to the workspace total.
        'breakdown' => $breakdown,
    ];
    $destination = $argv[1] ?? '/tmp/workspace-metrics/prepare.json';
    $directory = \dirname(path: $destination);
    if (!is_dir(filename: $directory) && !mkdir(directory: $directory, permissions: 0777, recursive: true) && !is_dir(filename: $directory)) {
        throw new RuntimeException(message: 'Unable to create the workspace metrics directory.');
    }
    if (false === file_put_contents(filename: $destination, data: json_encode(value: $report, flags: JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . "\n")) {
        throw new RuntimeException(message: 'Unable to write the workspace metrics report.');
    }
    // CircleCI's persist/attach logs provide the actual compressed transfer sizes.
    echo 'CI_WORKSPACE_SIZE ' . json_encode(value: $report, flags: JSON_THROW_ON_ERROR) . "\n";
} catch (Throwable $error) {
    fwrite(stream: STDERR, data: $error->getMessage() . "\n");

    exit(1);
}
