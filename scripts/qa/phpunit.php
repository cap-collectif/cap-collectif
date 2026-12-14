<?php

declare(strict_types=1);

// Run selected PHPUnit files with the application's PHP runtime.
require __DIR__ . '/../../vendor/autoload.php';

use Symfony\Component\Process\Process;

/**
 * Build a selected suite with absolute paths so its configuration can live in /tmp.
 *
 * @param list<string> $tests
 */
function selectedPhpunitConfigurationXml(array $tests): string
{
    if ([] === $tests) {
        throw new InvalidArgumentException(message: 'The PHPUnit selection must not be empty.');
    }

    $configuration = new DOMDocument();
    if (!$configuration->load(filename: 'phpunit.xml')) {
        throw new RuntimeException(message: 'Unable to read phpunit.xml.');
    }
    $configuration->documentElement->setAttribute(qualifiedName: 'defaultTestSuite', value: 'Selected tests');
    // The CircleCI checkout may not be writable by the application UID.
    $paths = (new DOMXPath(document: $configuration))->query(
        expression: '/phpunit/@bootstrap | /phpunit/@cacheResultFile | /phpunit/@cacheDirectory'
        . ' | /phpunit/coverage//directory | /phpunit/coverage//file | /phpunit/coverage/report/*/@outputFile'
        . ' | /phpunit/coverage/report/*/@outputDirectory | /phpunit/logging/*/@outputFile'
        . ' | /phpunit/extensions/extension/@file',
    );
    foreach ($paths as $path) {
        if ('' !== $path->nodeValue && !str_starts_with(haystack: $path->nodeValue, needle: '/')) {
            $path->nodeValue = getcwd() . '/' . $path->nodeValue;
        }
    }
    $suites = $configuration->getElementsByTagName(qualifiedName: 'testsuites')->item(index: 0);
    if (!$suites instanceof DOMElement) {
        throw new RuntimeException(message: 'phpunit.xml must define testsuites.');
    }
    while ($suites->firstChild) {
        $suites->removeChild(child: $suites->firstChild);
    }
    $suite = $configuration->createElement(localName: 'testsuite');
    $suite->setAttribute(qualifiedName: 'name', value: 'Selected tests');
    $suites->appendChild(node: $suite);
    foreach (array_unique(array: $tests) as $test) {
        if (!is_file(filename: $test) && !is_dir(filename: $test)) {
            throw new InvalidArgumentException(message: sprintf('PHPUnit selection does not exist: %s.', $test));
        }
        $element = $configuration->createElement(localName: is_dir(filename: $test) ? 'directory' : 'file');
        $element->appendChild(node: $configuration->createTextNode(data: realpath(path: $test)));
        $suite->appendChild(node: $element);
    }

    $xml = $configuration->saveXML();
    if (false === $xml) {
        throw new RuntimeException(message: 'Unable to serialize the selected PHPUnit configuration.');
    }

    return $xml;
}

$configuration = null;
$status = 1;

try {
    $options = [];
    for ($index = 1; $index < \count(value: $argv); ++$index) {
        [$option, $value] = array_pad(array: explode(separator: '=', string: $argv[$index], limit: 2), length: 2, value: null);
        if (!\in_array(needle: $option, haystack: ['--tests', '--filter', '--log-junit', '--testsuite'], strict: true)) {
            throw new InvalidArgumentException(message: 'Unknown PHPUnit runner option: ' . $option);
        }
        $value ??= $argv[++$index] ?? null;
        $key = substr(string: $option, offset: 2);
        if (null === $value || str_starts_with(haystack: (string) $value, needle: '--') || isset($options[$key])) {
            throw new InvalidArgumentException(message: 'Supply each PHPUnit runner option once, with a value: ' . $option);
        }
        $options[$key] = $value;
    }
    $command = [PHP_BINARY, '-d', 'memory_limit=-1', 'bin/phpunit', '--color', '--testdox'];
    if (isset($options['tests'])) {
        $selection = preg_split(pattern: '/\s+/', subject: trim(string: (string) $options['tests']), limit: -1, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $xml = selectedPhpunitConfigurationXml(tests: $selection);
        $configuration = tempnam(directory: sys_get_temp_dir(), prefix: 'capco-phpunit-selected-');
        if (false === $configuration || false === file_put_contents(filename: $configuration, data: $xml)) {
            throw new RuntimeException(message: 'Unable to write the selected PHPUnit configuration.');
        }
        $command[] = '--configuration=' . $configuration;
        $command[] = '--testsuite=Selected tests';
    } else {
        $command[] = '--configuration=phpunit.xml';
        $command[] = '--testsuite=' . ($options['testsuite'] ?? 'default');
    }
    if (isset($options['filter'])) {
        $command[] = '--filter=' . $options['filter'];
    }
    $report = $options['log-junit'] ?? null;
    if (null !== $report) {
        $directory = \dirname(path: (string) $report);
        if (!is_dir(filename: $directory) && !mkdir(directory: $directory, permissions: 0777, recursive: true) && !is_dir(filename: $directory)) {
            throw new RuntimeException(message: 'Unable to create the JUnit directory.');
        }
        if (file_exists(filename: $report) && !unlink(filename: $report)) {
            throw new RuntimeException(message: 'Unable to remove the previous JUnit report.');
        }
        $command[] = '--log-junit=' . $report;
    }
    $process = new Process(command: $command);
    $process->setTimeout(timeout: null);
    $status = $process->run(callback: static function (string $type, string $output): void {
        fwrite(stream: Process::ERR === $type ? STDERR : STDOUT, data: $output);
    });
    if (null !== $report && (!is_file(filename: $report) || 0 === filesize(filename: $report))) {
        throw new RuntimeException(message: 'The JUnit report is missing or empty.');
    }
} catch (Throwable $error) {
    fwrite(stream: STDERR, data: $error->getMessage() . "\n");
    $status = 1;
} finally {
    if (\is_string(value: $configuration) && is_file(filename: $configuration)) {
        unlink(filename: $configuration);
    }
}

exit($status);
