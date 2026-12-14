<?php

namespace Capco\Tests\Logger;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises real warning output in an isolated PHPUnit process and verifies bounded log persistence.
 */
final class IsolatedTestLoggingTest extends KernelTestCase
{
    public function testWarningsRemainAvailableWithoutBlockingAnIsolatedTest(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $logger = $container->get(id: 'logger');
        $marker = 'Isolated test logging ' . bin2hex(string: random_bytes(length: 8));
        for ($index = 0; $index < 256; ++$index) {
            $logger->warning($marker . ' ' . str_repeat(string: 'warning ', times: 128));
        }

        $log = fopen(filename: $container->getParameter(name: 'kernel.logs_dir') . '/test.log', mode: 'r');
        self::assertIsResource($log);

        try {
            fseek(stream: $log, offset: -4096, whence: \SEEK_END);
            $contents = stream_get_contents(stream: $log);
            self::assertIsString($contents);
            self::assertStringContainsString($marker, $contents);
        } finally {
            fclose(stream: $log);
        }
    }
}
