<?php

namespace Capco\Tests\UnitTests\Command;

use Capco\AppBundle\Command\GenerateCeseImportSqlCommand;
use Capco\AppBundle\Command\Service\CeseImportSqlGenerator;
use Capco\AppBundle\DTO\GoogleMapsAddress;
use Exercise\HTMLPurifierBundle\HTMLPurifiersRegistryInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * @internal
 *
 * @coversNothing
 */
final class GenerateCeseImportSqlCommandTest extends TestCase
{
    private const PETITION_HEADER = "ID,Référence,Titre,Description,Description (HTML),Type,Périmètre,État,Mode de signature,Date de début de signature,Date de fin de signature,Signatures en ligne,Signatures hors ligne,Signatures requises,Nombre de signatures enregistrées,Date de création,Date de publication,Réponse,Date de réponse,Lien de la réponse,Hashtag,URL,Nom de l'auteur,Email de l'auteur,Date de naissance de l'auteur,Adresse de l'auteur,Code postal de l'auteur,Ville de l'auteur,Type de compte de l'auteur";
    private const SIGNATURE_HEADER = 'ID signature,ID pétition,Référence pétition,Titre pétition,Date de signature,Périmètre,Nom du signataire,Email du signataire,Date de naissance du signataire,Adresse du signataire,Code postal du signataire,Ville du signataire,Type de compte du signataire';

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            unlink(filename: $file);
        }
    }

    public function testRealModeImportsContributorDetailsWithoutImportingCities(): void
    {
        $tester = $this->runCommand(petitions: $this->petitions(), signatures: $this->signatures());
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getErrorOutput());

        $petitions = $this->rows(sql: $tester->getDisplay(), table: 'petitions');
        $identities = $this->rows(sql: $tester->getDisplay(), table: 'identities');
        $votes = $this->rows(sql: $tester->getDisplay(), table: 'signatures');

        self::assertSame("Pétition d'essai", $petitions[0][4]);
        self::assertIsString($petitions[0][5]);
        self::assertStringContainsString('https://example.org/image.png', $petitions[0][5]);
        self::assertStringContainsString('#Essai', $petitions[0][5]);
        self::assertStringNotContainsString('onerror', $petitions[0][5]);
        self::assertSame('2025-03-19 13:15:00', $petitions[0][14]);
        self::assertSame(['author@example.org', "Nom d'auteur"], \array_slice(array: $identities[0], offset: 1, length: 2));
        self::assertSame('1990-12-30', $identities[0][6]);
        self::assertSame('900 rue Personnelle', GoogleMapsAddress::fromApi(response: (string) $identities[0][7])?->getFormatted());
        self::assertNull($identities[0][8]);
        self::assertSame('Utilisateur supprimé', $identities[1][2]);
        self::assertSame(['1992-11-25', '75003'], [$identities[2][6], $identities[2][8]]);
        self::assertSame('Adresse du signataire', GoogleMapsAddress::fromApi(response: (string) $identities[2][7])?->getFormatted());
        self::assertSame('<p>Texte de secours</p>', $petitions[1][5]);
        self::assertSame($petitions[0][0], $votes[0][1]);
        self::assertSame($petitions[0][6], $votes[0][2]);
        self::assertNull($votes[1][2]);
        self::assertNull($votes[2][2]);
        self::assertNotNull($votes[1][3]);
        self::assertNotNull($votes[2][3]);
        self::assertNotSame($votes[1][3], $votes[2][3]);
        self::assertStringNotContainsString(bin2hex(string: 'Adresse signataire ignorée'), $tester->getDisplay());
        self::assertStringNotContainsString(bin2hex(string: 'Adresse anonyme'), $tester->getDisplay());
        foreach (['Ville Réelle', 'Ville anonyme', 'Ville signataire'] as $city) {
            self::assertStringNotContainsString(bin2hex(string: $city), $tester->getDisplay());
        }
        self::assertStringContainsString(bin2hex(string: "admin'"), $tester->getDisplay());
        self::assertStringNotContainsString('{{', $tester->getDisplay());
    }

    public function testAnonymousModeKeepsLinksAndPopulatesOnlyNonEmptyContributorDetails(): void
    {
        $tester = $this->runCommand(petitions: $this->petitions(), signatures: $this->signatures(annotations: false), anonymize: true);
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getErrorOutput());

        $petitions = $this->rows(sql: $tester->getDisplay(), table: 'petitions');
        $identities = $this->rows(sql: $tester->getDisplay(), table: 'identities');
        $votes = $this->rows(sql: $tester->getDisplay(), table: 'signatures');

        self::assertStringContainsString("CONCAT('petition-cese-anonymized-', p.id)", $tester->getDisplay());
        self::assertSame($identities[0][1], $petitions[0][6]);
        self::assertSame($petitions[0][6], $votes[0][2]);
        self::assertIsString($votes[0][2]);
        self::assertStringEndsWith('@cese.invalid', $votes[0][2]);
        self::assertSame('1985-04-12', $identities[0][6]);
        self::assertSame('12 rue de l’Exemple', GoogleMapsAddress::fromApi(response: (string) $identities[0][7])?->getFormatted());
        self::assertNull($identities[0][8]);
        self::assertSame('75000', $identities[2][8]);

        foreach (["Nom d'auteur", 'author@example.org', 'Alias signataire', '900 rue Personnelle', 'Ville Réelle', '1990-12-30', 'Adresse signataire ignorée', 'Adresse du signataire', 'voter@example.org'] as $sensitive) {
            self::assertStringNotContainsString($sensitive, $tester->getDisplay());
            self::assertStringNotContainsString(bin2hex(string: $sensitive), $tester->getDisplay());
        }
    }

    public function testImportUsesConfiguredStatusesAndLeavesStepAndFormSettingsUntouched(): void
    {
        $columns = array_fill_keys(keys: explode(separator: ',', string: self::PETITION_HEADER), value: '');
        $columns = array_replace($columns, [
            'Titre' => 'Pétition de test',
            'Description' => 'Texte',
            'État' => 'Publiée',
            'Signatures en ligne' => '0',
            'Nombre de signatures enregistrées' => '0',
            'Date de création' => '3/17/25 11:00',
        ]);
        $petitions = self::PETITION_HEADER . "\n";
        $dates = [
            ['19/3/2025', '3/18/25 9:00'],
            ['', '3/18/25 9:00'],
            ['', ''],
            ['18/3/2025', '3/18/25 9:00'],
        ];
        foreach ($dates as $index => [$start, $publication]) {
            $petitions .= implode(separator: ',', array: array_replace($columns, [
                'ID' => (string) ($index + 1),
                'Date de début de signature' => $start,
                'Date de publication' => $publication,
            ])) . "\n";
        }

        $tester = $this->runCommand(petitions: $petitions, signatures: self::SIGNATURE_HEADER . "\n");
        self::assertSame(Command::SUCCESS, $tester->getStatusCode(), $tester->getErrorOutput());
        self::assertSame([
            '2025-03-19 00:00:00',
            '2025-03-18 09:00:00',
            '2025-03-17 11:00:00',
            '2025-03-18 09:00:00',
        ], array_column(array: $this->rows(sql: $tester->getDisplay(), table: 'petitions'), column_key: 9));
        $sql = $tester->getDisplay();
        self::assertStringContainsString("WHEN 'published' THEN @cese_open_status_id WHEN 'archived' THEN @cese_rejected_status_id", $sql);
        self::assertStringContainsString('UPDATE proposal_form' . "\n" . 'SET last_proposal_reference', $sql);
        foreach (['UPDATE step', 'INSERT INTO status', 'INSERT INTO question', 'INSERT INTO response ', 'INSERT INTO requirement'] as $operation) {
            self::assertStringNotContainsString($operation, $sql);
        }
    }

    /** @dataProvider invalidCsvProvider */
    public function testInvalidInputProducesStderrAndNoSql(string $search, string $replacement, bool $isSignature, string $expectedError): void
    {
        $petitions = $this->petitions();
        $signatures = $this->signatures();
        if ($isSignature) {
            $signatures = str_replace(search: $search, replace: $replacement, subject: $signatures);
        } else {
            $petitions = str_replace(search: $search, replace: $replacement, subject: $petitions);
        }
        $tester = $this->runCommand(petitions: $petitions, signatures: $signatures);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString($expectedError, $tester->getErrorOutput());
        self::assertStringNotContainsString('900 rue Personnelle', $tester->getErrorOutput());
    }

    /** @return iterable<string, array{string, string, bool, string}> */
    public static function invalidCsvProvider(): iterable
    {
        yield 'wrong header' => ['Description (HTML)', 'HTML', false, 'unexpected CSV columns'];

        yield 'short record' => ['Créée,', 'Créée', false, 'invalid column count'];

        yield 'unknown petition' => ['12,100,', '12,900,', true, 'unknown petition ID'];

        yield 'duplicate signature' => ['12,100,', '11,100,', true, 'duplicate signature ID'];

        yield 'unterminated quoted field' => ['75002,Ville anonyme,Type ignoré', '75002,Ville anonyme,"Type ignoré', true, 'invalid quoting'];

        yield 'invalid date' => ['3/19/25 11:00', '2/31/25 11:00', true, 'invalid or missing date'];

        yield 'no possible signing start' => ['3/18/25 11:00', '', false, 'missing start, publication and creation dates'];

        yield 'count mismatch' => ['Mode ignoré,,,4,', 'Mode ignoré,,,5,', false, 'signature count does not match'];

        yield 'missing email' => ['author@EXAMPLE.ORG', '', true, 'invalid or missing email'];
    }

    private function runCommand(string $petitions, string $signatures, bool $anonymize = false): CommandTester
    {
        $config = \HTMLPurifier_Config::createDefault();
        $config->set(key: 'Cache.DefinitionImpl', value: null);
        $registry = $this->createMock(HTMLPurifiersRegistryInterface::class);
        $registry->method('get')->with('user')->willReturn(new \HTMLPurifier(config: $config));
        $tester = new CommandTester(command: new GenerateCeseImportSqlCommand(generator: new CeseImportSqlGenerator(purifiers: $registry)));
        $tester->execute(input: [
            'petitions-csv' => $this->csv(content: $petitions),
            'signatures-csv' => $this->csv(content: $signatures),
            'admin-id' => "admin'",
            'collect-step-id' => 'step-for-test',
            '--anonymize' => $anonymize,
        ], options: ['capture_stderr_separately' => true]);

        return $tester;
    }

    private function csv(string $content): string
    {
        $path = tempnam(directory: sys_get_temp_dir(), prefix: 'cese-test-');
        self::assertNotFalse($path);
        $this->files[] = $path;
        file_put_contents(filename: $path, data: $content);

        return $path;
    }

    private function petitions(): string
    {
        $rows = <<<'CSV'
            100,reference-a,Pétition d'essai,,"<img src=""https://example.org/image.png"" alt=""image"" onerror=""alert(1)"">
            ",Type ignoré,Périmètre ignoré,Invalidated,Mode ignoré,,,4,,,4,3/18/25 9:00,3/18/25 10:00,Réponse de test,3/19/25 13:15,,#Essai,,Nom d'auteur,author@example.org,30/12/1990,900 rue Personnelle,,Ville Réelle,Type ignoré
            200,reference-b,Brouillon,Texte de secours,,,,Créée,,,,0,,,0,3/18/25 11:00,,,,,,,$$,,,,,,Type ignoré
            CSV;

        return "\xEF\xBB\xBF" . self::PETITION_HEADER . "\n" . $rows . "\n";
    }

    private function signatures(bool $annotations = true): string
    {
        $rows = <<<'CSV'
            11,100,reference-modifiée,Ancien titre,3/19/25 10:00,,Alias signataire,author@EXAMPLE.ORG,,Adresse signataire ignorée,,,Type ignoré
            12,100,reference-a,Pétition,3/19/25 11:00,,Alias signataire,author@example.org,,,,,Type ignoré
            13,100,reference-a,Pétition,3/19/25 12:00,,,,25/11/1991,Adresse anonyme,75002,Ville anonyme,Type ignoré
            14,100,reference-a,Pétition,3/19/25 13:00,,Nom votant,voter@example.org,25/11/1992,Adresse du signataire,75003,Ville signataire,Type ignoré
            CSV;

        return ($annotations ? ",Note,,,,,,,,,,,\n" : '') . self::SIGNATURE_HEADER . "\n" . $rows . "\n";
    }

    /** @return list<list<null|int|string>> */
    private function rows(string $sql, string $table): array
    {
        self::assertSame(1, preg_match(pattern: '/INSERT INTO cese_' . $table . ' VALUES\n(.*?);\n/s', subject: $sql, matches: $block));

        $rows = [];
        foreach (explode(separator: "\n", string: $block[1]) as $line) {
            preg_match_all(pattern: "/CONVERT\\(X'([0-9a-f]*)' USING utf8mb4\\)|NULL|[0-9]+/", subject: $line, matches: $matches, flags: \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);

            $row = [];
            foreach ($matches as $token) {
                $row[] = match (true) {
                    null !== $token[1] => (string) hex2bin(string: $token[1]),
                    'NULL' === $token[0] => null,
                    default => (int) $token[0],
                };
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
