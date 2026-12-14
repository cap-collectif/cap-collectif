<?php

namespace Application\Migrations;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\MigrationHelper\AbstractLocaleMigration;

final class Version20191127173039 extends AbstractLocaleMigration
{
    private const GET_DEFAULT_SQL = "select value from site_parameter where keyname='global.locale';";

    public function getLocales(): array
    {
        return $this->setDefaultFromPreviousConf(
            locales: [
                new Locale(code: 'fr-FR', traductionKey: 'french'),
                new Locale(code: 'en-GB', traductionKey: 'english'),
                new Locale(code: 'de-DE', traductionKey: 'deutsch'),
                new Locale(code: 'es-ES', traductionKey: 'spanish'),
                new Locale(code: 'nl-NL', traductionKey: 'dutchman'),
            ],
            previousConfDefaultCode: $this->getPreviousConfDefaultCode()
        );
    }

    private function setDefaultFromPreviousConf(
        array $locales,
        string $previousConfDefaultCode
    ): array {
        foreach ($locales as $locale) {
            if ($locale->getCode() === $previousConfDefaultCode) {
                $locale
                    ->enable()
                    ->publish()
                    ->setDefault()
                ;

                break;
            }
        }

        return $locales;
    }

    private function getPreviousConfDefaultCode(): string
    {
        return $this->connection->executeQuery(sql: self::GET_DEFAULT_SQL)->fetch(fetchMode: \PDO::FETCH_COLUMN)
            ?? 'fr-FR';
    }
}
