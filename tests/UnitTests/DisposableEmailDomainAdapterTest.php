<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Utils\DisposableEmailDomainAdapter;
use EmailChecker\EmailChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

/**
 * @internal
 *
 * @coversNothing
 */
final class DisposableEmailDomainAdapterTest extends TestCase
{
    public function testValidatesEmailsAfterReplacingTheCachedList(): void
    {
        $source = tempnam(directory: sys_get_temp_dir(), prefix: 'email-domains-');
        $replacement = tempnam(directory: sys_get_temp_dir(), prefix: 'email-domains-');

        try {
            file_put_contents(filename: $source, data: "# Disposable domains\n YOPMAIL.FR \n\n");
            $cache = new ArrayAdapter();
            (new DisposableEmailDomainAdapter(filename: $source, cache: $cache))->warmUp(cacheDir: sys_get_temp_dir());

            $checker = new EmailChecker(adapter: new DisposableEmailDomainAdapter(filename: $source, cache: $cache));
            self::assertFalse($checker->isValid(email: 'test@YopMail.fr'));
            self::assertTrue($checker->isValid(email: 'test@sub.yopmail.fr'));
            self::assertTrue($checker->isValid(email: 'test@example.net'));

            file_put_contents(filename: $replacement, data: "# Disposable domains\n EXAMPLE.NET \n");
            rename(from: $replacement, to: $source);

            $checker = new EmailChecker(adapter: new DisposableEmailDomainAdapter(filename: $source, cache: $cache));
            self::assertTrue($checker->isValid(email: 'test@yopmail.fr'));
            self::assertFalse($checker->isValid(email: 'test@example.net'));
        } finally {
            unlink(filename: $source);
            if (is_file(filename: $replacement)) {
                unlink(filename: $replacement);
            }
        }
    }
}
