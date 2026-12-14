<?php

declare(strict_types=1);

namespace Capco\AppBundle\Antivirus;

use Psr\Log\LoggerInterface;

class ClamdManager
{
    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function start(): bool
    {
        exec(command: 'supervisorctl start clamd 2>&1', output: $output, result_code: $exitCode);
        $this->logger->info(message: 'ClamdManager: Starting clamd', context: [
            'exitCode' => $exitCode,
            'output' => implode(separator: "\n", array: $output),
        ]);

        return 0 === $exitCode || str_contains(haystack: implode(separator: '', array: $output), needle: 'already started');
    }

    public function stop(): bool
    {
        exec(command: 'supervisorctl stop clamd 2>&1', output: $output, result_code: $exitCode);
        $this->logger->info(message: 'ClamdManager: Stopping clamd', context: [
            'exitCode' => $exitCode,
            'output' => implode(separator: "\n", array: $output),
        ]);

        return 0 === $exitCode || str_contains(haystack: implode(separator: '', array: $output), needle: 'not running');
    }

    public function isRunning(): bool
    {
        exec(command: 'supervisorctl status clamd 2>&1', output: $output, result_code: $exitCode);

        return str_contains(haystack: implode(separator: '', array: $output), needle: 'RUNNING');
    }
}
