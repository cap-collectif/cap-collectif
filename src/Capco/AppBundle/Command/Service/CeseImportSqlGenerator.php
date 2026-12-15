<?php

namespace Capco\AppBundle\Command\Service;

use Exercise\HTMLPurifierBundle\HTMLPurifiersRegistryInterface;
use Ramsey\Uuid\Uuid;

/**
 * @phpstan-type Identity array{string, null|string, string, int, string, string, null|string, null|string, null|string}
 * @phpstan-type PersonalDetails array{null|string, null|string, null|string}
 * @phpstan-type ExpectedSignatures array{location: string, 'Signatures en ligne': int, 'Nombre de signatures enregistrées': int}
 */
final class CeseImportSqlGenerator
{
    private const PETITION_HEADERS = [
        'ID', 'Référence', 'Titre', 'Description', 'Description (HTML)', 'Type', 'Périmètre', 'État',
        'Mode de signature', 'Date de début de signature', 'Date de fin de signature',
        'Signatures en ligne', 'Signatures hors ligne', 'Signatures requises', 'Nombre de signatures enregistrées',
        'Date de création', 'Date de publication', 'Réponse', 'Date de réponse', 'Lien de la réponse', 'Hashtag',
        'URL', "Nom de l'auteur", "Email de l'auteur", "Date de naissance de l'auteur", "Adresse de l'auteur",
        "Code postal de l'auteur", "Ville de l'auteur", "Type de compte de l'auteur",
    ];

    private const SIGNATURE_HEADERS = [
        'ID signature', 'ID pétition', 'Référence pétition', 'Titre pétition', 'Date de signature', 'Périmètre',
        'Nom du signataire', 'Email du signataire', 'Date de naissance du signataire', 'Adresse du signataire',
        'Code postal du signataire', 'Ville du signataire', 'Type de compte du signataire',
    ];

    private const CSV_FIELD = '(?:"(?:[^"]++|"")*+"|[^,"\r\n]*+)';

    private const STATUSES = [
        'Créée' => 'draft',
        'En validation technique' => 'draft',
        'Publiée' => 'published',
        'Rejetée (seuil non atteint)' => 'archived',
        'Retirée' => 'deleted',
        'invalidated' => 'trashed',
    ];

    public function __construct(private readonly HTMLPurifiersRegistryInterface $purifiers) {}

    public function generate(string $petitionsCsv, string $signaturesCsv, string $adminId, string $stepId, bool $anonymize): string
    {
        $identities = [];
        $petitions = [];
        $expectedSignatures = [];
        $referenceNumbers = [0, 0];

        foreach ($this->readCsv(path: $petitionsCsv, headers: self::PETITION_HEADERS) as $record => $row) {
            $location = "{$petitionsCsv}, record {$record}";
            $sourceId = $this->number(value: $row['ID'], field: 'ID', location: $location, min: 1);
            if (isset($petitions[$sourceId])) {
                throw $this->invalid(location: $location, field: 'ID', problem: 'duplicate petition ID');
            }

            $sourceStatus = trim(string: $row['État']);
            if ('invalidated' === strtolower(string: $sourceStatus)) {
                $sourceStatus = 'invalidated';
            }
            $status = self::STATUSES[$sourceStatus]
                ?? throw $this->invalid(location: $location, field: 'État', problem: 'unknown petition status');
            $open = (int) ('published' === $status);
            $createdAt = $this->date(value: $row['Date de création'], input: 'm/d/y G:i', output: 'Y-m-d H:i:s', field: 'Date de création', location: $location);
            $publishedAt = $this->date(value: $row['Date de publication'], input: 'm/d/y G:i', output: 'Y-m-d H:i:s', field: 'Date de publication', location: $location);
            $signatureStartAt = $this->date(value: $row['Date de début de signature'], input: 'j/n/Y', output: 'Y-m-d H:i:s', field: 'Date de début de signature', location: $location)
                ?? $publishedAt ?? $createdAt
                ?? throw $this->invalid(location: $location, field: 'Date de début de signature', problem: 'missing start, publication and creation dates');
            $createdAt ??= $signatureStartAt;
            if ($open && (null === $publishedAt || substr(string: $publishedAt, offset: 0, length: 10) !== substr(string: $signatureStartAt, offset: 0, length: 10))) {
                // Collect vote deadlines use the publication day as their starting point.
                $publishedAt = $signatureStartAt;
            }
            $response = $this->optional(value: $row['Réponse']);
            $responseAt = $this->date(value: $row['Date de réponse'], input: 'm/d/y G:i', output: 'Y-m-d H:i:s', field: 'Date de réponse', location: $location, required: null !== $response);
            $archivedOrTrashedAt = match ($status) {
                'archived' => $this->date(value: $row['Date de fin de signature'], input: 'j/n/Y', output: 'Y-m-d H:i:s', field: 'Date de fin de signature', location: $location, required: true),
                'trashed' => $responseAt ?? $publishedAt ?? throw $this->invalid(location: $location, field: 'Date de publication', problem: 'missing invalidation date'),
                default => null,
            };
            if (\in_array(needle: $status, haystack: ['published', 'archived', 'trashed'], strict: true) && null === $publishedAt) {
                throw $this->invalid(location: $location, field: 'Date de publication', problem: 'missing publication date');
            }

            $name = trim(string: $row["Nom de l'auteur"]);
            $email = preg_match(pattern: '/[\p{L}\p{N}]/u', subject: $name)
                ? $this->email(value: $row["Email de l'auteur"], field: "Email de l'auteur", location: $location)
                : null;
            [$authorId, $authorEmail] = $this->registerIdentity(
                identities: $identities,
                source: "petition:{$sourceId}",
                email: $email,
                name: $name,
                createdAt: $createdAt,
                author: true,
                anonymize: $anonymize,
                details: null === $email ? [null, null, null] : $this->personalDetails(row: $row, suffix: "de l'auteur", location: $location, anonymize: $anonymize)
            );
            $title = $this->limited(value: $row['Titre'], length: 255, field: 'Titre', location: $location)
                ?? throw $this->invalid(location: $location, field: 'Titre', problem: 'missing title');
            $petitions[$sourceId] = [
                $this->uuid(name: "petition:{$sourceId}"),
                ++$referenceNumbers[$open],
                $open,
                $status,
                $title,
                $this->petitionBody(row: $row, location: $location),
                $authorEmail,
                null === $authorEmail ? $authorId : null,
                $createdAt,
                $publishedAt,
                $archivedOrTrashedAt,
                null !== $response ? $this->uuid(name: "response:{$sourceId}") : null,
                null !== $response ? $this->uuid(name: "response-author:{$sourceId}") : null,
                null !== $response ? $this->plainTextHtml(text: $response) : null,
                $responseAt,
                $this->token(),
            ];
            $expectedSignatures[$sourceId] = [
                'location' => $location,
                'Signatures en ligne' => $this->number(value: $row['Signatures en ligne'], field: 'Signatures en ligne', location: $location),
                'Nombre de signatures enregistrées' => $this->number(
                    value: $row['Nombre de signatures enregistrées'],
                    field: 'Nombre de signatures enregistrées',
                    location: $location
                ),
            ];
        }

        if ([] === $petitions) {
            throw new \RuntimeException(message: "{$petitionsCsv}: no petitions");
        }

        $signatures = $this->signatures(path: $signaturesCsv, petitions: $petitions, expectedSignatures: $expectedSignatures, identities: $identities, anonymize: $anonymize);
        $template = file_get_contents(filename: __DIR__ . '/../../Resources/sql/cese-import.template.sql');
        if (false === $template) {
            throw new \RuntimeException(message: 'Unable to read the CESE SQL template.');
        }

        return strtr(string: $template, from: [
            '{{ADMIN_ID}}' => $this->literal(value: trim(string: $adminId)),
            '{{COLLECT_STEP_ID}}' => $this->literal(value: trim(string: $stepId)),
            '{{MODE}}' => $anonymize ? 'anonymized' : 'real',
            '{{ANONYMIZED}}' => $anonymize ? '1' : '0',
            '{{DATA}}' => $this->inserts(table: 'cese_petitions', rows: $petitions)
                . $this->inserts(table: 'cese_identities', rows: $identities)
                . $this->inserts(table: 'cese_signatures', rows: $signatures),
        ]);
    }

    /**
     * @param array<int, list<null|int|string>> $petitions
     * @param array<int, ExpectedSignatures>    $expectedSignatures
     * @param array<string, Identity>           $identities
     *
     * @return array<int, list<null|int|string>>
     */
    private function signatures(string $path, array $petitions, array $expectedSignatures, array &$identities, bool $anonymize): array
    {
        $counts = [];
        $signatures = [];
        $voters = [];

        foreach ($this->readCsv(path: $path, headers: self::SIGNATURE_HEADERS, signatureAnnotations: true) as $record => $row) {
            $location = "{$path}, record {$record}";
            $id = $this->number(value: $row['ID signature'], field: 'ID signature', location: $location, min: 1);
            if (isset($signatures[$id])) {
                throw $this->invalid(location: $location, field: 'ID signature', problem: 'duplicate signature ID');
            }
            $petition = $this->number(value: $row['ID pétition'], field: 'ID pétition', location: $location, min: 1);
            if (!isset($petitions[$petition])) {
                throw $this->invalid(location: $location, field: 'ID pétition', problem: 'unknown petition ID');
            }
            $counts[$petition] = ($counts[$petition] ?? 0) + 1;
            $date = $this->date(value: $row['Date de signature'], input: 'm/d/y G:i', output: 'Y-m-d H:i:s', field: 'Date de signature', location: $location, required: true);
            $name = trim(string: $row['Nom du signataire']);
            $email = trim(string: $row['Email du signataire']);
            $voterEmail = null;
            if ('' !== $name || '' !== $email) {
                $email = $this->email(value: $email, field: 'Email du signataire', location: $location);
                [, $voterEmail] = $this->registerIdentity(
                    identities: $identities,
                    source: "signature:{$id}",
                    email: $email,
                    name: $name,
                    createdAt: $date,
                    author: false,
                    anonymize: $anonymize,
                    details: $this->personalDetails(row: $row, suffix: 'du signataire', location: $location, anonymize: $anonymize)
                );
            }

            // The first signature in the export keeps the account vote for this petition.
            if (null !== $voterEmail) {
                $accountVote = !isset($voters[$petition][$voterEmail]);
                $voters[$petition][$voterEmail] = true;
                $voterEmail = $accountVote ? $voterEmail : null;
            }
            $signatures[$id] = [
                $id,
                $petitions[$petition][0],
                $voterEmail,
                null === $voterEmail ? $this->uuid(name: "participant:{$id}") : null,
                null === $voterEmail ? $this->token() : null,
                $date,
            ];
        }

        foreach ($expectedSignatures as $id => $expected) {
            foreach (['Signatures en ligne', 'Nombre de signatures enregistrées'] as $field) {
                if ($expected[$field] !== ($counts[$id] ?? 0)) {
                    throw $this->invalid(location: $expected['location'], field: $field, problem: 'signature count does not match the signature CSV');
                }
            }
        }

        return $signatures;
    }

    /**
     * @param array<string, Identity> $identities
     * @param PersonalDetails         $details
     *
     * @return array{string, null|string}
     */
    private function registerIdentity(
        array &$identities,
        string $source,
        ?string $email,
        string $name,
        string $createdAt,
        bool $author,
        bool $anonymize,
        array $details
    ): array {
        $key = $email ?? $source;
        if (isset($identities[$key])) {
            $identity = &$identities[$key];
            $identity[4] = min($identity[4], $createdAt);
            $identity[6] ??= $details[0];
            $identity[7] ??= $details[1];
            $identity[8] ??= $details[2];

            return [$identity[0], $identity[1]];
        }

        // Petitions are registered before signatures so exported author names take precedence.
        $id = $this->uuid(name: $anonymize ? "fictitious:{$source}" : "identity:{$key}");
        if (null === $email) {
            $name = 'Utilisateur supprimé';
        } elseif ($anonymize) {
            $name = 'Utilisateur CESE ' . substr(string: $id, offset: 0, length: 12);
            $email = "{$id}@cese.invalid";
        } elseif ('' === $name) {
            $name = 'Signataire CESE';
        }
        $identities[$key] = [$id, $email, mb_substr(string: $name, start: 0, length: 255), (int) $author, $createdAt, $this->token(), ...$details];

        return [$id, $email];
    }

    /**
     * @param array<string, string> $row
     *
     * @return PersonalDetails
     */
    private function personalDetails(array $row, string $suffix, string $location, bool $anonymize): array
    {
        $birthField = "Date de naissance {$suffix}";
        $addressField = "Adresse {$suffix}";
        $zipField = "Code postal {$suffix}";
        $birthdate = $this->date(value: $row[$birthField], input: 'j/n/Y', output: 'Y-m-d', field: $birthField, location: $location);
        $address = $this->limited(value: $row[$addressField], length: 255, field: $addressField, location: $location);
        $zipCode = $this->limited(value: $row[$zipField], length: 10, field: $zipField, location: $location);
        if ($anonymize) {
            $birthdate = null === $birthdate ? null : '1985-04-12';
            $address = null === $address ? null : '12 rue de l’Exemple';
            $zipCode = null === $zipCode ? null : '75000';
        }

        // Use the address format CapCo already accepts for manual entry, without geocoding the CSV.
        $postalAddress = null === $address ? null : json_encode(value: [[
            'formatted_address' => $address,
            'address_components' => [],
            'geometry' => ['location' => ['lat' => 0, 'lng' => 0], 'location_type' => ''],
            'types' => [],
        ]], flags: \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);

        return [$birthdate, $postalAddress, $zipCode];
    }

    /** @param array<string, string> $row */
    private function petitionBody(array $row, string $location): string
    {
        $html = $this->purifiers->get(profile: 'user')->purify(html: trim(string: $row['Description (HTML)']));
        if (!preg_match(pattern: '/[^\p{Z}\s]/u', subject: html_entity_decode(string: strip_tags(string: $html))) && !preg_match(pattern: '/<(img|iframe)\b/i', subject: $html)) {
            $text = $this->optional(value: $row['Description'])
                ?? throw $this->invalid(location: $location, field: 'Description (HTML)', problem: 'no usable description');
            $html = $this->plainTextHtml(text: $text);
        }
        $hashtag = $this->optional(value: $row['Hashtag']);

        return null === $hashtag ? $html : $html . "\n" . $this->plainTextHtml(text: $hashtag);
    }

    private function plainTextHtml(string $text): string
    {
        return '<p>' . nl2br(string: htmlspecialchars(string: $text, flags: \ENT_QUOTES | \ENT_SUBSTITUTE, encoding: 'UTF-8'), use_xhtml: false) . '</p>';
    }

    /**
     * @param list<string> $headers
     *
     * @return \Generator<int, array<string, string>>
     */
    private function readCsv(string $path, array $headers, bool $signatureAnnotations = false): \Generator
    {
        $file = is_file(filename: $path) ? @fopen(filename: $path, mode: 'rb') : false;
        if (false === $file) {
            throw new \RuntimeException(message: "{$path}: unable to open CSV");
        }

        try {
            // Strip a UTF-8 BOM before fgetcsv so the first header may also be quoted.
            if ("\xEF\xBB\xBF" !== fread(stream: $file, length: 3)) {
                rewind(stream: $file);
            }
            $record = 1;
            $header = $this->readRecord(file: $file, location: "{$path}, record {$record}");
            if ($signatureAnnotations && \is_array(value: $header) && \count(value: $headers) === \count(value: $header) && '' === $header[0]) {
                ++$record;
                $header = $this->readRecord(file: $file, location: "{$path}, record {$record}");
            }
            if ($headers !== $header) {
                throw $this->invalid(location: "{$path}, record {$record}", field: 'header', problem: 'unexpected CSV columns or order');
            }

            while (false !== ($values = $this->readRecord(file: $file, location: "{$path}, record " . ++$record))) {
                if (\count(value: $headers) !== \count(value: $values) || !mb_check_encoding(value: $values, encoding: 'UTF-8')) {
                    throw $this->invalid(location: "{$path}, record {$record}", field: 'CSV', problem: 'invalid column count or UTF-8 encoding');
                }

                yield $record => array_combine(keys: $headers, values: $values);
            }
            if (!feof(stream: $file)) {
                throw $this->invalid(location: "{$path}, record {$record}", field: 'CSV', problem: 'unable to finish reading CSV');
            }
        } finally {
            fclose(stream: $file);
        }
    }

    /**
     * @param resource $file
     *
     * @return false|list<null|string>
     */
    private function readRecord($file, string $location): array|false
    {
        $start = ftell(stream: $file);
        $columns = fgetcsv(stream: $file, length: 0, separator: ',', enclosure: '"', escape: '');
        if (false === $columns) {
            return false;
        }

        $end = ftell(stream: $file);
        if (false === $start || false === $end) {
            throw $this->invalid(location: $location, field: 'CSV', problem: 'unable to read record');
        }
        // fgetcsv accepts some malformed quotes, including an unterminated final field.
        $raw = stream_get_contents(stream: $file, length: $end - $start, offset: $start);
        if (false === $raw || !preg_match(pattern: '/\A' . self::CSV_FIELD . '(?:,' . self::CSV_FIELD . ')*+(?:\r\n|\n|\r)?\z/', subject: $raw)) {
            throw $this->invalid(location: $location, field: 'CSV', problem: 'invalid quoting');
        }

        return array_values(array: $columns);
    }

    /** @return ($required is true ? string : null|string) */
    private function date(string $value, string $input, string $output, string $field, string $location, bool $required = false): ?string
    {
        $value = trim(string: $value);
        if ('' === $value && !$required) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat(format: '!' . $input, datetime: $value, timezone: new \DateTimeZone(timezone: 'UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if (false === $date || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
            throw $this->invalid(location: $location, field: $field, problem: 'invalid or missing date');
        }

        return $date->format(format: $output);
    }

    private function number(string $value, string $field, string $location, int $min = 0): int
    {
        $number = filter_var(value: trim(string: $value), filter: \FILTER_VALIDATE_INT, options: ['options' => ['min_range' => $min, 'max_range' => 2147483647]]);
        if (false === $number) {
            throw $this->invalid(location: $location, field: $field, problem: 'invalid integer');
        }

        return $number;
    }

    private function email(string $value, string $field, string $location): string
    {
        $value = mb_strtolower(string: trim(string: $value));
        if (mb_strlen(string: $value) > 255 || false === filter_var(value: $value, filter: \FILTER_VALIDATE_EMAIL)) {
            throw $this->invalid(location: $location, field: $field, problem: 'invalid or missing email');
        }

        return $value;
    }

    private function optional(string $value): ?string
    {
        $value = trim(string: $value);

        return '' === $value ? null : $value;
    }

    private function limited(string $value, int $length, string $field, string $location): ?string
    {
        $value = $this->optional(value: $value);
        if (null !== $value && mb_strlen(string: $value) > $length) {
            throw $this->invalid(location: $location, field: $field, problem: 'value exceeds the database field length');
        }

        return $value;
    }

    private function invalid(string $location, string $field, string $problem): \RuntimeException
    {
        return new \RuntimeException(message: "{$location}, {$field}: {$problem}");
    }

    private function uuid(string $name): string
    {
        return Uuid::uuid5(ns: Uuid::NAMESPACE_URL, name: 'capco:cese-import:' . $name)->toString();
    }

    private function token(): string
    {
        return bin2hex(string: random_bytes(length: 32));
    }

    /** @param array<list<null|int|string>> $rows */
    private function inserts(string $table, array $rows): string
    {
        $sql = '';
        foreach (array_chunk(array: $rows, length: 150) as $chunk) {
            $values = [];
            foreach ($chunk as $row) {
                $literals = [];
                foreach ($row as $value) {
                    $literals[] = $this->literal(value: $value);
                }
                $values[] = '    (' . implode(separator: ', ', array: $literals) . ')';
            }
            $sql .= "INSERT INTO {$table} VALUES\n" . implode(separator: ",\n", array: $values) . ";\n\n";
        }

        return $sql;
    }

    private function literal(int|string|null $value): string
    {
        return match (true) {
            null === $value => 'NULL',
            \is_int(value: $value) => (string) $value,
            default => "CONVERT(X'" . bin2hex(string: $value) . "' USING utf8mb4)",
        };
    }
}
