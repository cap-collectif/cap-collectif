<?php

declare(strict_types=1);

namespace Capco\AppBundle\Antivirus;

use Capco\AppBundle\Toggle\Manager;
use Psr\Log\LoggerInterface;

class AntivirusScanner
{
    private const CLAMD_SOCKET_PATH = '/var/run/clamav/clamd.sock';
    private const LAST_SCAN_DATE_PATH = '/var/www/public/media/clamav-logs/last_scan_date.txt';
    private const SOCKET_TIMEOUT = 30;
    private const CHUNK_SIZE = 8192;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly Manager $toggleManager
    ) {}

    /**
     * Scan a file for viruses using clamd.
     *
     * @return ScanResult The result of the scan
     */
    public function scan(string $filePath): ScanResult
    {
        if (!$this->toggleManager->isActive(name: Manager::antivirus)) {
            $this->logger->info(message: 'AntivirusScanner: Feature disabled, skipping scan', context: ['filePath' => $filePath]);

            return ScanResult::clean();
        }

        if (!file_exists(filename: $filePath)) {
            $this->logger->error(message: 'AntivirusScanner: File does not exist', context: ['filePath' => $filePath]);

            return ScanResult::error(message: 'File does not exist');
        }

        $socket = $this->connectToClamd();
        if (null === $socket) {
            $this->logger->warning(message: 'AntivirusScanner: clamd unavailable, skipping scan', context: ['filePath' => $filePath]);

            return ScanResult::unavailable();
        }

        try {
            $result = $this->performScan(socket: $socket, filePath: $filePath);

            if ($result->isClean()) {
                $this->touchLastScanDate();
            }

            return $result;
        } finally {
            fclose(stream: $socket);
        }
    }

    public function scanAndDeleteIfInfected(string $filePath): ScanResult
    {
        $result = $this->scan(filePath: $filePath);

        if ($result->isInfected()) {
            $this->deleteFile(filePath: $filePath);
            $this->logger->warning(message: 'AntivirusScanner: Infected file deleted', context: [
                'filePath' => $filePath,
                'virusName' => $result->getVirusName(),
            ]);
        }

        return $result;
    }

    /**
     * @return null|resource
     */
    private function connectToClamd()
    {
        $socketPath = 'unix://' . self::CLAMD_SOCKET_PATH;

        $socket = @fsockopen(hostname: $socketPath, port: -1, error_code: $errno, error_message: $errstr, timeout: self::SOCKET_TIMEOUT);

        if (false === $socket) {
            $this->logger->warning(message: 'AntivirusScanner: Failed to connect to clamd', context: [
                'socketPath' => self::CLAMD_SOCKET_PATH,
                'errno' => $errno,
                'errstr' => $errstr,
            ]);

            return null;
        }

        stream_set_timeout(stream: $socket, seconds: self::SOCKET_TIMEOUT);

        return $socket;
    }

    /**
     * Perform scan using INSTREAM protocol.
     * This streams file content to clamd instead of asking clamd to read from disk,
     * avoiding permission issues with temp files.
     *
     * @param resource $socket
     */
    private function performScan($socket, string $filePath): ScanResult
    {
        $fileHandle = @fopen(filename: $filePath, mode: 'r');
        if (false === $fileHandle) {
            $this->logger->error(message: 'AntivirusScanner: Cannot open file for reading', context: ['filePath' => $filePath]);

            return ScanResult::error(message: 'Cannot open file for reading');
        }

        try {
            // Send INSTREAM command
            if (false === fwrite(stream: $socket, data: "nINSTREAM\n")) {
                return ScanResult::error(message: 'Failed to send INSTREAM command');
            }

            // Stream file content in chunks
            while (!feof(stream: $fileHandle)) {
                $chunk = fread(stream: $fileHandle, length: self::CHUNK_SIZE);
                if (false === $chunk) {
                    return ScanResult::error(message: 'Failed to read file chunk');
                }

                $chunkLen = \strlen(string: $chunk);
                if ($chunkLen > 0) {
                    // Send 4-byte length prefix (big-endian) followed by chunk data
                    $lengthPrefix = pack('N', $chunkLen);
                    if (false === fwrite(stream: $socket, data: $lengthPrefix . $chunk)) {
                        return ScanResult::error(message: 'Failed to send chunk to clamd');
                    }
                }
            }

            // Send zero-length chunk to signal end of stream
            if (false === fwrite(stream: $socket, data: pack('N', 0))) {
                return ScanResult::error(message: 'Failed to send end-of-stream marker');
            }

            $response = fgets(stream: $socket);

            if (false === $response || '' === $response) {
                $this->logger->error(message: 'AntivirusScanner: No response from clamd', context: ['filePath' => $filePath]);

                return ScanResult::error(message: 'No response from clamd');
            }

            return $this->parseResponse(response: $response, filePath: $filePath);
        } finally {
            fclose(stream: $fileHandle);
        }
    }

    private function parseResponse(string $response, string $filePath): ScanResult
    {
        $response = trim(string: $response);

        // INSTREAM response format: "stream: OK" or "stream: VirusName FOUND"
        // nSCAN response format: "/path/to/file: OK" or "/path/to/file: VirusName FOUND"
        if (str_ends_with(haystack: $response, needle: ': OK')) {
            $this->logger->info(message: 'AntivirusScanner: File is clean', context: ['filePath' => $filePath]);

            return ScanResult::clean();
        }

        if (str_contains(haystack: $response, needle: ' FOUND')) {
            // Extract virus name: "stream: VirusName FOUND" or "/path/to/file: VirusName FOUND"
            $pattern = '/: (.+) FOUND$/';
            if (preg_match(pattern: $pattern, subject: $response, matches: $matches)) {
                $virusName = $matches[1];
                $this->logger->error(message: 'AntivirusScanner: Virus detected', context: [
                    'filePath' => $filePath,
                    'virusName' => $virusName,
                ]);

                return ScanResult::infected(virusName: $virusName);
            }

            return ScanResult::infected(virusName: 'Unknown');
        }

        if (str_contains(haystack: $response, needle: ' ERROR') || str_contains(haystack: $response, needle: 'INSTREAM size limit exceeded')) {
            $this->logger->error(message: 'AntivirusScanner: Scan error', context: [
                'filePath' => $filePath,
                'response' => $response,
            ]);

            return ScanResult::error(message: $response);
        }

        $this->logger->error(message: 'AntivirusScanner: Unknown response', context: [
            'filePath' => $filePath,
            'response' => $response,
        ]);

        return ScanResult::error(message: 'Unknown response: ' . $response);
    }

    private function deleteFile(string $filePath): void
    {
        if (file_exists(filename: $filePath)) {
            if (!unlink(filename: $filePath)) {
                $this->logger->error(message: 'AntivirusScanner: Failed to delete infected file', context: ['filePath' => $filePath]);
            }
        }
    }

    private function touchLastScanDate(): void
    {
        $dir = \dirname(path: self::LAST_SCAN_DATE_PATH);
        if (!is_dir(filename: $dir)) {
            return;
        }

        touch(filename: self::LAST_SCAN_DATE_PATH);
    }
}
