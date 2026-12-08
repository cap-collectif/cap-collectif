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
        $source = tempnam(sys_get_temp_dir(), 'email-domains-');
        $replacement = tempnam(sys_get_temp_dir(), 'email-domains-');

        try {
            file_put_contents($source, "# Disposable domains\n YOPMAIL.FR \n\n");
            $cache = new ArrayAdapter();
            (new DisposableEmailDomainAdapter($source, $cache))->warmUp(sys_get_temp_dir());

            $checker = new EmailChecker(new DisposableEmailDomainAdapter($source, $cache));
            self::assertFalse($checker->isValid('test@YopMail.fr'));
            self::assertTrue($checker->isValid('test@sub.yopmail.fr'));
            self::assertTrue($checker->isValid('test@example.net'));

            file_put_contents($replacement, "# Disposable domains\n EXAMPLE.NET \n");
            rename($replacement, $source);

            $checker = new EmailChecker(new DisposableEmailDomainAdapter($source, $cache));
            self::assertTrue($checker->isValid('test@yopmail.fr'));
            self::assertFalse($checker->isValid('test@example.net'));
        } finally {
            unlink($source);
            if (is_file($replacement)) {
                unlink($replacement);
            }
        }
    }
}
