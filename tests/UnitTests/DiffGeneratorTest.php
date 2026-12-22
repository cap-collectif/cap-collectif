<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionModal;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Generator\DiffGenerator;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the rendered changes on real opinion versions and modals.
 */
final class DiffGeneratorTest extends TestCase
{
    private DiffGenerator $generator;

    protected function setUp(): void
    {
        $this->generator = new DiffGenerator(cacheDir: sys_get_temp_dir());
    }

    public function testVersionComparesDecodedHtmlWithItsParent(): void
    {
        $parent = (new Opinion())->setBody(body: '&lt;p&gt;Un &eacute;t&eacute; chaud.&lt;/p&gt;');
        $version = (new OpinionVersion())->setParent(parent: $parent);
        $version->setBody(body: '&lt;p&gt;Un &eacute;t&eacute; doux.&lt;/p&gt;');

        $this->generator->generate(entity: $version);

        self::assertSame(
            '<p>Un été <del class="diffmod">chaud</del><ins class="diffmod">doux</ins>.</p>',
            $version->getDiff()
        );
    }

    public function testModalShowsDeletedAndInsertedTableCells(): void
    {
        $modal = new OpinionModal();
        $modal->setBefore(before: '<table><tr><td>Avant</td></tr></table>');
        $modal->setAfter(after: '<table><tr><td>Après</td></tr></table>');

        $this->generator->generate(entity: $modal);

        self::assertSame(
            '<table><tr><td class="del"><del class="diffdel">Avant </del></td></tr>'
            . '<tr><td class="ins"><ins class="diffins">Apr&#xE8;s </ins></td></tr></table>',
            trim(string: $modal->getDiff())
        );
    }
}
