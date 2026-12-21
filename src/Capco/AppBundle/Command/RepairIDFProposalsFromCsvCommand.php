<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Elasticsearch\ElasticsearchDoctrineListener;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\AppBundle\Repository\ProposalDistrictRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'capco:repair:idf-proposals-from-csv',
    description: 'Restore IDF proposal content from the historical CSV export.'
)]
class RepairIDFProposalsFromCsvCommand extends Command
{
    private const BATCH_SIZE = 50;
    private const ALLOWED_PROPOSAL_FORM_REFERENCES = [2, 3, 7, 11, 15, 16, 18];
    private const DISTRICT_NAMES_BY_DEPARTMENT = [
        '75' => 'Paris (75)',
        '77' => 'Seine-et-Marne (77)',
        '78' => 'Yvelines (78)',
        '91' => 'Essonne (91)',
        '92' => 'Hauts-de-Seine (92)',
        '93' => 'Seine-Saint-Denis (93)',
        '94' => 'Val-de-Marne (94)',
        '95' => "Val-d'Oise (95)",
    ];
    private const IMPACT_ZONE_CHOICE_LABELS = [
        'Quartier',
        'Communal',
        'Intercommunal',
        'Départemental',
        'Régional',
    ];
    private const IMPACT_ZONE_CONFIG_BY_FORM_REFERENCE = [
        2 => ['questionTitle' => 'Zone d’impact'],
        11 => [
            'questionTitle' => 'Zone d’impact du projet',
            'choiceLabels' => self::IMPACT_ZONE_CHOICE_LABELS,
        ],
        15 => [
            'questionTitle' => 'Zone d’impact du projet',
            'choiceLabels' => self::IMPACT_ZONE_CHOICE_LABELS,
        ],
        16 => [
            'questionTitle' => "Zone d'impact du projet",
            'choiceLabels' => self::IMPACT_ZONE_CHOICE_LABELS,
        ],
        18 => [
            'questionTitle' => "Zone d'impact du projet",
            'choiceLabels' => self::IMPACT_ZONE_CHOICE_LABELS,
        ],
    ];
    private const PROJECT_TYPE_CONFIG_BY_FORM_REFERENCE = [
        2 => [
            'questionTitle' => 'Je souhaite...',
            'labels' => [
                'Projet local' => 'Déposer un Projet Local',
                'Grand projet' => 'Renseigner la présentation de mon Grand Projet',
            ],
        ],
        3 => [
            'questionTitle' => 'Je souhaite...',
            'labels' => [
                'Projet local' => 'Déposer un Projet Local',
                'Grand projet' => 'Renseigner la présentation de mon Grand Projet',
            ],
        ],
        7 => [
            'questionTitle' => 'Téléservice',
            'labels' => [
                'Projet local' => 'Projet local',
                'Grand projet' => 'Grand projet',
            ],
        ],
        11 => [
            'questionTitle' => 'Téléservice',
            'labels' => [
                'Projet local' => 'Projet local',
                'Grand projet' => 'Grand projet',
            ],
        ],
        15 => [
            'questionTitle' => 'Téléservice',
            'labels' => [
                'Projet local' => 'Projet local',
                'Grand projet' => 'Grand projet',
            ],
        ],
        16 => [
            'questionTitle' => 'Téléservice',
            'labels' => [
                'Projet local' => 'Projet local',
                'Grand projet' => 'Grand projet',
            ],
        ],
        18 => [
            'questionTitle' => 'Téléservice',
            'labels' => [
                'Projet local' => 'Projet local',
                'Grand projet' => 'Grand projet',
            ],
        ],
    ];
    private const PROJECT_OWNER_CONFIG_BY_FORM_REFERENCE = [
        2 => [
            'grandProjectQuestionTitle' => 'Grand projet / Raison sociale du porteur de projet',
            'localAssociationQuestionTitles' => [
                'Association avec numéro SIRET / Raison sociale',
                'Association sans SIRET avec RNA / Raison sociale',
                'Association sans SIRET sans RNA / Raison sociale',
            ],
            'localProjectQuestionTitlesByStructure' => [
                'Association' => 'Association sans SIRET sans RNA / Raison sociale',
                'Entreprise' => 'Entreprise ou autre orga / Raison sociale',
                'Autre organisme privé' => 'Entreprise ou autre orga / Raison sociale',
                'Organisme public' => 'Organisme public / Raison sociale',
            ],
        ],
        3 => [
            'grandProjectQuestionTitle' => 'Grand projet / Raison sociale du porteur de projet',
            'localAssociationQuestionTitles' => [
                'Association avec numéro SIRET / Raison sociale',
                'Association sans SIRET avec RNA / Raison sociale',
                'Association sans SIRET sans RNA / Raison sociale',
            ],
            'localProjectQuestionTitlesByStructure' => [
                'Association' => 'Association sans SIRET sans RNA / Raison sociale',
                'Entreprise' => 'Entreprise ou autre orga / Raison sociale',
                'Autre organisme privé' => 'Entreprise ou autre orga / Raison sociale',
                'Organisme public' => 'Organisme public / Raison sociale',
            ],
        ],
        7 => ['questionTitle' => 'Nom de votre structure'],
        11 => ['questionTitle' => 'Nom de votre structure'],
        15 => ['questionTitle' => 'Nom de votre structure'],
        16 => ['questionTitle' => 'Nom de votre structure'],
        18 => ['questionTitle' => 'Nom de votre structure'],
    ];
    private const SEAT_ADDRESS_CONFIG_BY_FORM_REFERENCE = [
        2 => [
            'associationQuestionTitles' => [
                'Association avec numéro SIRET / Adresse du siège social',
                'Association sans SIRET avec RNA / Adresse du siège social',
                'Association sans SIRET sans RNA / Adresse du siège social',
            ],
            'questionTitlesByStructure' => [
                'Association' => 'Association sans SIRET sans RNA / Adresse du siège social',
                'Entreprise' => 'Entreprise ou autre orga / Adresse du siège social',
                'Autre organisme privé' => 'Entreprise ou autre orga / Adresse du siège social',
                'Organisme public' => 'Organisme public / Adresse du siège social',
            ],
        ],
        3 => [
            'associationQuestionTitles' => [
                'Association avec numéro SIRET / Adresse du siège social',
                'Association sans SIRET avec RNA / Adresse du siège social',
                'Association sans SIRET sans RNA / Adresse du siège social',
            ],
            'questionTitlesByStructure' => [
                'Association' => 'Association sans SIRET sans RNA / Adresse du siège social',
                'Entreprise' => 'Entreprise ou autre orga / Adresse du siège social',
                'Autre organisme privé' => 'Entreprise ou autre orga / Adresse du siège social',
                'Organisme public' => 'Organisme public / Adresse du siège social',
            ],
        ],
        11 => [
            'questionTitles' => [
                'direct' => 'Adresse du siège social',
                'line1' => 'Siège social  - adresse ligne 1',
                'line2' => 'Siège social - adresse ligne 2',
                'line3' => 'Siège social - adresse ligne 3',
                'postalCode' => 'Siège social - adresse ligne 4 code postal',
                'city' => 'Siège social - adresse ligne 5 ville',
            ],
        ],
        16 => [
            'questionTitles' => [
                'line1' => 'Siège social - adresse ligne 1',
                'line2' => 'Siège social - adresse ligne 2',
                'line3' => 'Siège social - adresse ligne 3',
                'postalCode' => 'Siège social - adresse ligne 4 code postal',
                'city' => 'Siège social - adresse ligne 5 ville',
            ],
        ],
        18 => [
            'questionTitles' => [
                'line1' => 'Siège social - adresse ligne 1',
                'line2' => 'Siège social - adresse ligne 2',
                'line3' => 'Siège social - adresse ligne 3',
                'line4' => 'Siège social - adresse ligne 4',
                'postalCode' => 'Siège social - adresse ligne 4 code postal',
                'city' => 'Siège social - adresse ligne 5 ville',
            ],
        ],
    ];
    private const STRUCTURE_CONFIG_BY_FORM_REFERENCE = [
        2 => [
            'questionTitles' => [
                'Projet local' => 'Projet Local / Je suis...',
                'Grand projet' => 'Grand Projet / Je suis...',
            ],
            'labels' => [
                'Association' => 'Une association',
                'Entreprise' => 'Une entreprise',
                'Autre organisme privé' => 'Un autre organisme privé',
                'Organisme public' => 'Un organisme public',
            ],
        ],
        3 => [
            'questionTitles' => [
                'Projet local' => 'Projet Local / Je suis...',
                'Grand projet' => 'Grand Projet / Je suis...',
            ],
            'labels' => [
                'Association' => 'Une association',
                'Entreprise' => 'Une entreprise',
                'Autre organisme privé' => 'Un autre organisme privé',
                'Organisme public' => 'Un organisme public',
            ],
        ],
        7 => [
            'questionTitles' => [
                'Projet local' => 'Libellé Famille - Bénéficiaire',
                'Grand projet' => 'Libellé Famille - Bénéficiaire',
            ],
            'labels' => [
                'Association' => 'Association',
                'Entreprise' => 'Entreprise',
                'Organisme public' => 'Organisme public',
            ],
        ],
        11 => [
            'questionTitles' => [
                'Projet local' => 'Libellé Famille - Bénéficiaire',
                'Grand projet' => 'Libellé Famille - Bénéficiaire',
            ],
            'labels' => [
                'Association' => 'Association',
                'Entreprise' => 'Entreprise',
                'Autre organisme privé' => 'Autre organisme privé',
                'Organisme public' => 'Organisme public',
            ],
        ],
        15 => [
            'questionTitles' => [
                'Projet local' => 'Libellé Famille - Bénéficiaire',
                'Grand projet' => 'Libellé Famille - Bénéficiaire',
            ],
            'labels' => [
                'Association' => 'Associations',
                'Entreprise' => 'Entreprise',
                'Autre organisme privé' => 'Autre organisme privé',
                'Organisme public' => 'Organisme public',
            ],
        ],
        16 => [
            'questionTitles' => [
                'Projet local' => 'Libellé Famille - Bénéficiaire',
                'Grand projet' => 'Libellé Famille - Bénéficiaire',
            ],
            'labels' => [
                'Association' => 'Association',
                'Organisme public' => 'Organisme public',
            ],
        ],
        18 => [
            'questionTitles' => [
                'Projet local' => 'Libellé Famille - Bénéficiaire',
                'Grand projet' => 'Libellé Famille - Bénéficiaire',
            ],
            'labels' => [
                'Association' => 'Association',
                'Commune' => 'Commune',
                'Autre organisme public' => 'Organisme public',
                'Syndicat de communes ou mixtes' => 'Syndicat de communes ou mixtes',
                'Lycée ou collège public (EPLE)' => 'Lycée ou collège public (EPLE)',
            ],
        ],
    ];
    private const THEME_TITLES_BY_CSV_VALUE = [
        "L'alimentation" => "L'alimentation",
        "La propreté, les déchets et l'économie circulaire" => "La propreté, les déchets et l'économie circulaire",
        'La santé environnementale' => 'La santé environnementale',
        'Vélo et mobilités propres du quotidien' => 'Le vélo et mobilités propres du quotidien',
        "Les énergies renouvelables et l'efficacité énergétique" => "Les énergies renouvelables et l'efficacité énergétique",
        'Les espaces verts et la biodiversité' => 'Les espaces verts et la biodiversité',
    ];
    private const SUMMARY_MAX_LENGTH = 255;
    private const CSV_HEADERS = [
        'id',
        'date',
        'édition',
        'type de projet',
        'thématique',
        'structure',
        'porteur',
        'adresse siège social',
        'nom du projet',
        'nbr votes',
        'résumé',
        'description',
        'adresse du projet',
        "zone d'impact",
        'département',
        'commune',
        'code action',
        'intitulé action budgétaire',
        'subvention',
        'lien',
        'lat',
        'long',
        'visuel',
        'geo',
        'url_image',
    ];

    public function __construct(
        private readonly ProposalRepository $proposalRepository,
        private readonly AbstractResponseRepository $abstractResponseRepository,
        private readonly ProposalDistrictRepository $proposalDistrictRepository,
        private readonly ThemeRepository $themeRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ElasticsearchDoctrineListener $elasticsearchDoctrineListener,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this
            ->addArgument(name: 'filePath', mode: InputArgument::REQUIRED, description: 'Path to the IDF CSV export.')
            ->addOption(name: 'delimiter', shortcut: 'd', mode: InputOption::VALUE_REQUIRED, description: 'CSV delimiter.', default: ';')
            ->addOption(name: 'apply', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Persist the Proposal updates.')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $filePath = (string) $input->getArgument(name: 'filePath');
        $delimiter = (string) $input->getOption(name: 'delimiter');
        $apply = (bool) $input->getOption(name: 'apply');

        if (1 !== \strlen(string: $delimiter)) {
            $io->error(message: 'The delimiter must be exactly one character.');

            return Command::FAILURE;
        }

        if (!is_file(filename: $filePath) || !is_readable(filename: $filePath)) {
            $io->error(message: "CSV file not found or not readable: {$filePath}");

            return Command::FAILURE;
        }

        $fileSize = filesize(filename: $filePath);
        if (false === $fileSize) {
            $io->error(message: "Unable to read the CSV file size: {$filePath}");

            return Command::FAILURE;
        }

        try {
            $log = $this->createLogFile(filePath: $filePath);
        } catch (\Throwable $exception) {
            $io->error(message: $exception->getMessage());

            return Command::FAILURE;
        }

        $io->section(message: 'CSV validation');
        $io->text(message: 'Checking the CSV structure and every data row.');
        $validationProgress = $io->createProgressBar(max: max(1, $fileSize));
        $validationProgress->start();

        $file = new \SplFileObject(filename: $filePath, mode: 'r');
        $isCsvValid = $this->validateCsv(file: $file, delimiter: $delimiter, log: $log, progressBar: $validationProgress);
        $validationProgress->finish();
        $io->newLine(count: 2);

        if (!$isCsvValid) {
            $io->error(
                message: sprintf(
                    'CSV format errors found. Log: %s',
                    $log->getPathname()
                )
            );

            return Command::FAILURE;
        }

        $io->success(message: 'CSV validation completed successfully.');

        if ($apply) {
            $this->disableAutomaticElasticsearchIndexation();
        }

        $io->section(message: 'Proposal processing');
        $io->note(
            message: $apply
                ? 'Apply mode: Proposal updates will be persisted. Elasticsearch must be reindexed separately.'
                : 'Dry-run mode: no database update or Elasticsearch indexation will be persisted.'
        );

        $file = new \SplFileObject(filename: $filePath, mode: 'r');
        $processingProgress = $io->createProgressBar(max: max(1, $fileSize));
        $processingProgress->start();
        $headerIndexes = [];
        $isHeader = true;
        $rowsRead = 0;
        $proposalsRead = 0;
        $proposalsToUpdate = 0;
        $rows = [];
        $rowNumber = 0;

        while (true) {
            $row = $file->fgetcsv(separator: $delimiter, enclosure: '"', escape: '');
            if (false === $row && $file->eof()) {
                break;
            }
            if ([null] === $row) {
                $this->updateProgress(progressBar: $processingProgress, file: $file);

                continue;
            }
            if (false === $row) {
                $this->updateProgress(progressBar: $processingProgress, file: $file);
                $processingProgress->finish();
                $io->newLine(count: 2);
                $io->error(message: 'The CSV file changed after validation.');

                return Command::FAILURE;
            }

            if ($isHeader) {
                $headerIndexes = array_flip(array: $this->normalizeCsvHeaders(headers: $row));
                $isHeader = false;
                $this->updateProgress(progressBar: $processingProgress, file: $file);

                continue;
            }

            ++$rowNumber;
            ++$rowsRead;
            $rows[] = [
                'rowNumber' => $rowNumber,
                'reference' => $this->extractReference(row: $row, headerIndexes: $headerIndexes),
                'values' => $row,
            ];
            if (self::BATCH_SIZE === \count(value: $rows)) {
                $batchResult = null;

                try {
                    $batchResult = $this->processBatch(rows: $rows, headerIndexes: $headerIndexes, apply: $apply);
                } catch (\Throwable $exception) {
                    $this->writeBatchErrorLog(log: $log, rows: $rows, exception: $exception);
                } finally {
                    $this->entityManager->clear();
                }

                if (null !== $batchResult) {
                    $proposalsRead += \count(value: $batchResult['proposals']);
                    $proposalsToUpdate += $batchResult['updatedProposalCount'];
                    $this->writeBatchLog(
                        log: $log,
                        rows: $rows,
                        proposals: $batchResult['proposals'],
                        partialReasonsByProposalReference: $batchResult['partialReasonsByProposalReference']
                    );
                }
                $rows = [];
                $this->updateProgress(progressBar: $processingProgress, file: $file);
            }
        }

        // Process the remaining rows when the final batch contains fewer than 50 entries.
        if ([] !== $rows) {
            $batchResult = null;

            try {
                $batchResult = $this->processBatch(rows: $rows, headerIndexes: $headerIndexes, apply: $apply);
            } catch (\Throwable $exception) {
                $this->writeBatchErrorLog(log: $log, rows: $rows, exception: $exception);
            } finally {
                $this->entityManager->clear();
            }

            if (null !== $batchResult) {
                $proposalsRead += \count(value: $batchResult['proposals']);
                $proposalsToUpdate += $batchResult['updatedProposalCount'];
                $this->writeBatchLog(
                    log: $log,
                    rows: $rows,
                    proposals: $batchResult['proposals'],
                    partialReasonsByProposalReference: $batchResult['partialReasonsByProposalReference']
                );
            }
        }
        $processingProgress->finish();
        $io->newLine(count: 2);

        $io->success(
            message: sprintf(
                '%d CSV row(s) read, %d Proposal(s) found and %d Proposal(s) %s. Log: %s',
                $rowsRead,
                $proposalsRead,
                $proposalsToUpdate,
                $apply ? 'updated' : 'to update',
                $log->getPathname()
            )
        );
        if ($apply && 0 < $proposalsToUpdate) {
            $io->warning(message: [
                'Elasticsearch was not updated by this command.',
                'Run "bin/console capco:es:populate proposal" to reindex all Proposals.',
            ]);
        }

        return Command::SUCCESS;
    }

    private function validateCsv(
        \SplFileObject $file,
        string $delimiter,
        \SplFileObject $log,
        ProgressBar $progressBar
    ): bool {
        $isValid = true;
        $rowNumber = 0;
        $isHeader = true;
        $headerIndexes = [];
        $seenReferences = [];
        while (true) {
            $position = $this->getFilePosition(file: $file);
            $row = $file->fgetcsv(separator: $delimiter, enclosure: '"', escape: '');
            $this->updateProgress(progressBar: $progressBar, file: $file);

            // Empty lines are ignored, they don't change anything.
            if ([null] === $row) {
                continue;
            }

            // If fgetcsv returned false, we might be at the end of file.
            if (false === $row && $file->eof()) {
                break;
            }

            // If fgetcsv returned false and we're not at the end of file, then it's a real error.
            if (false === $row) {
                ++$rowNumber;
                $isValid = false;
                $this->writeLogEntry(log: $log, rowNumber: $rowNumber, reference: 'unknown', status: 'error', reason: 'Unable to read a CSV row.');
                if ($position === $this->getFilePosition(file: $file)) {
                    $file->fgets();
                }

                continue;
            }

            // The first non-empty line has to be valid headers.
            if ($isHeader) {
                $headers = $this->normalizeCsvHeaders(headers: $row);

                try {
                    $this->validateCsvHeaders(headers: $headers);
                    $headerIndexes = array_flip(array: $headers);
                } catch (\Throwable $exception) {
                    $isValid = false;
                    $this->writeLogEntry(log: $log, rowNumber: 0, reference: 'unknown', status: 'error', reason: $exception->getMessage());
                }
                $isHeader = false;

                continue;
            }

            ++$rowNumber;
            $reference = $this->extractReference(row: $row, headerIndexes: $headerIndexes);

            try {
                $this->validateCsvRow(row: $row);
                if (isset($headerIndexes['id'])) {
                    $this->validateProposalReference(reference: $reference, seenReferences: $seenReferences);
                }
            } catch (\Throwable $exception) {
                $isValid = false;
                $this->writeLogEntry(log: $log, rowNumber: $rowNumber, reference: $reference, status: 'error', reason: $exception->getMessage());
            }
        }
        if ($isHeader) {
            $isValid = false;
            $this->writeLogEntry(log: $log, rowNumber: 0, reference: 'unknown', status: 'error', reason: 'Unable to read the CSV header.');
        }

        return $isValid;
    }

    private function updateProgress(ProgressBar $progressBar, \SplFileObject $file): void
    {
        $progressBar->setProgress(step: $this->getFilePosition(file: $file));
    }

    /** @param list<string> $headers */
    private function validateCsvHeaders(array $headers): void
    {
        $expectedHeaders = self::CSV_HEADERS;
        sort(array: $expectedHeaders);
        sort(array: $headers);
        if ($expectedHeaders !== $headers) {
            throw new \RuntimeException(message: 'The CSV header does not contain exactly the expected columns.');
        }
    }

    /** @param list<null|string> $row */
    private function validateCsvRow(array $row): void
    {
        if (\count(value: self::CSV_HEADERS) !== \count(value: $row)) {
            throw new \RuntimeException(
                message: sprintf('Expected %d columns, got %d.', \count(value: self::CSV_HEADERS), \count(value: $row))
            );
        }
    }

    /** @param array<string, true> $seenReferences */
    private function validateProposalReference(string $reference, array &$seenReferences): void
    {
        $this->parseReference(reference: $reference);
        if (isset($seenReferences[$reference])) {
            throw new \RuntimeException(message: "Duplicate proposal reference: {$reference}.");
        }

        $seenReferences[$reference] = true;
    }

    /**
     * @param list<null|string> $headers
     *
     * @return list<string>
     */
    private function normalizeCsvHeaders(array $headers): array
    {
        $normalizedHeaders = [];
        foreach ($headers as $header) {
            $normalizedHeaders[] = mb_strtolower(string: (string) $header);
        }
        // Strip a possible UTF-8 BOM from the first CSV header.
        $normalizedHeaders[0] = preg_replace(pattern: '/^\xEF\xBB\xBF/', replacement: '', subject: $normalizedHeaders[0]);

        return $normalizedHeaders;
    }

    /**
     * @param list<null|string>  $row
     * @param array<string, int> $headerIndexes
     */
    private function extractReference(array $row, array $headerIndexes): string
    {
        if (!isset($headerIndexes['id'])) {
            return 'unknown';
        }

        $reference = trim(string: (string) $row[$headerIndexes['id']], characters: " \t\n\r\0\x0B\"'");

        return '' === $reference ? 'unknown' : $reference;
    }

    /**
     * @param list<null|string>  $row
     * @param array<string, int> $headerIndexes
     */
    private function getCsvValue(array $row, array $headerIndexes, string $header): string
    {
        return trim(string: (string) $row[$headerIndexes[$header]]);
    }

    private function getFilePosition(\SplFileObject $file): int
    {
        $position = $file->ftell();
        if (false === $position) {
            throw new \RuntimeException(message: 'Unable to get the CSV file position.');
        }

        return $position;
    }

    /**
     * @throws \JsonException
     */
    private function formatAddress(string $formattedAddress, string $latitude, string $longitude, string $geo): ?string
    {
        if ('' === $formattedAddress) {
            return null;
        }

        $address = ['formatted_address' => $formattedAddress];
        $coordinates = $this->extractCoordinates(latitude: $latitude, longitude: $longitude, geo: $geo);
        if (null !== $coordinates) {
            $address['geometry'] = [
                'location' => $coordinates,
                'location_type' => '',
            ];
        }

        return json_encode(value: [$address], flags: \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
    }

    /** @return null|array{lat: float, lng: float} */
    private function extractCoordinates(string $latitude, string $longitude, string $geo): ?array
    {
        if (is_numeric(value: $latitude) && is_numeric(value: $longitude)) {
            return ['lat' => (float) $latitude, 'lng' => (float) $longitude];
        }

        $coordinates = preg_split(pattern: '/\s*,\s*/', subject: $geo);
        if (
            false === $coordinates
            || 2 !== \count(value: $coordinates)
            || !is_numeric(value: $coordinates[0])
            || !is_numeric(value: $coordinates[1])
        ) {
            return null;
        }

        return ['lat' => (float) $coordinates[0], 'lng' => (float) $coordinates[1]];
    }

    /**
     * @param list<array{
     *     rowNumber: int,
     *     reference: string,
     *     values: list<null|string>
     * }> $rows
     * @param array<string, int> $headerIndexes
     *
     * @return array{
     *     proposals: list<Proposal>,
     *     updatedProposalCount: int,
     *     partialReasonsByProposalReference: array<string, list<string>>
     * }
     *
     * @throws \JsonException
     */
    private function processBatch(array $rows, array $headerIndexes, bool $apply): array
    {
        $proposals = $this->findProposals(rows: $rows);
        $proposalsByReference = $this->indexProposalsByReference(proposals: $proposals);
        $transform = static fn (array $config): string => $config['questionTitle'];

        $mappedValues = [];

        foreach (self::PROJECT_TYPE_CONFIG_BY_FORM_REFERENCE as $key => $config2) {
            $mappedValues[$key] = $transform(config: $config2);
        }

        $projectTypeResponsesByProposalId = $this->abstractResponseRepository
            ->findValueResponsesByProposalId(
                proposals: $proposals,
                questionTitlesByFormReference: $mappedValues
            )
        ;
        $transform = static fn (array $config): string => $config['questionTitle'];

        $mappedValues2 = [];

        foreach (self::IMPACT_ZONE_CONFIG_BY_FORM_REFERENCE as $key => $config2) {
            $mappedValues2[$key] = $transform(config: $config2);
        }

        $impactZoneResponsesByProposalId = $this->abstractResponseRepository
            ->findValueResponsesByProposalId(
                proposals: $proposals,
                questionTitlesByFormReference: $mappedValues2
            )
        ;
        $transform = static fn (array $config): array => array_values(array: array_unique(
            array: $config['questionTitles']
        ));

        $mappedValues3 = [];

        foreach (self::STRUCTURE_CONFIG_BY_FORM_REFERENCE as $key => $config2) {
            $mappedValues3[$key] = $transform(config: $config2);
        }

        $structureResponsesByProposalIdAndQuestionTitle = $this->abstractResponseRepository
            ->findValueResponsesByProposalIdAndQuestionTitle(
                proposals: $proposals,
                questionTitlesByFormReference: $mappedValues3
            )
        ;
        $projectOwnerResponsesByProposalIdAndQuestionTitle = $this->abstractResponseRepository
            ->findValueResponsesByProposalIdAndQuestionTitle(
                proposals: $proposals,
                questionTitlesByFormReference: $this->getProjectOwnerQuestionTitlesByFormReference()
            )
        ;
        $seatAddressResponsesByProposalIdAndQuestionTitle = $this->abstractResponseRepository
            ->findValueResponsesByProposalIdAndQuestionTitle(
                proposals: $proposals,
                questionTitlesByFormReference: $this->getSeatAddressQuestionTitlesByFormReference()
            )
        ;
        $updatedProposalCount = 0;
        $partialReasonsByProposalReference = [];

        foreach ($rows as $row) {
            $proposal = $proposalsByReference[$row['reference']] ?? null;
            if (null === $proposal) {
                continue;
            }

            $partialReasonsByProposalReference[$row['reference']] = $this->updateProposalFromCsv(
                proposal: $proposal,
                projectTypeResponse: $projectTypeResponsesByProposalId[$proposal->getId()] ?? null,
                impactZoneResponse: $impactZoneResponsesByProposalId[$proposal->getId()] ?? null,
                structureResponsesByQuestionTitle: $structureResponsesByProposalIdAndQuestionTitle[$proposal->getId()] ?? [],
                projectOwnerResponsesByQuestionTitle: $projectOwnerResponsesByProposalIdAndQuestionTitle[$proposal->getId()] ?? [],
                seatAddressResponsesByQuestionTitle: $seatAddressResponsesByProposalIdAndQuestionTitle[$proposal->getId()] ?? [],
                row: $row['values'],
                headerIndexes: $headerIndexes
            );
            ++$updatedProposalCount;
        }

        if ($apply && 0 < $updatedProposalCount) {
            $this->entityManager->flush();
        }

        return [
            'proposals' => $proposals,
            'updatedProposalCount' => $updatedProposalCount,
            'partialReasonsByProposalReference' => $partialReasonsByProposalReference,
        ];
    }

    /**
     * @param list<array{reference: string, ...}> $rows
     *
     * @return list<Proposal>
     */
    private function findProposals(array $rows): array
    {
        $referencesByForm = [];
        foreach ($rows as $row) {
            [$formReference, $proposalReference] = $this->parseReference(reference: $row['reference']);
            $referencesByForm[$formReference][] = $proposalReference;
        }

        return $this->proposalRepository->findByFormAndReferences(referencesByForm: $referencesByForm);
    }

    /** @return array{int, int} */
    private function parseReference(string $reference): array
    {
        if (1 !== preg_match(pattern: '/^(\d+)-(\d+)$/', subject: $reference, matches: $matches)) {
            throw new \RuntimeException(message: "Invalid proposal reference: {$reference}.");
        }

        $formReference = (int) $matches[1];
        if (!\in_array(needle: $formReference, haystack: self::ALLOWED_PROPOSAL_FORM_REFERENCES, strict: true)) {
            throw new \RuntimeException(message: "Proposal form reference is not allowed: {$formReference}.");
        }

        return [$formReference, (int) $matches[2]];
    }

    /**
     * @param list<Proposal> $proposals
     *
     * @return array<string, Proposal>
     */
    private function indexProposalsByReference(array $proposals): array
    {
        $proposalsByReference = [];
        foreach ($proposals as $proposal) {
            $proposalsByReference[$this->getProposalReference(proposal: $proposal)] = $proposal;
        }

        return $proposalsByReference;
    }

    private function getProposalReference(Proposal $proposal): string
    {
        return sprintf(
            '%d-%d',
            $proposal->getProposalForm()->getReference(),
            $proposal->getReference()
        );
    }

    /** @return array<int, list<string>> */
    private function getProjectOwnerQuestionTitlesByFormReference(): array
    {
        $questionTitlesByFormReference = [];
        foreach (self::PROJECT_OWNER_CONFIG_BY_FORM_REFERENCE as $formReference => $config) {
            $questionTitles = isset($config['questionTitle'])
                ? [$config['questionTitle']]
                : [
                    $config['grandProjectQuestionTitle'],
                    ...array_values(array: $config['localProjectQuestionTitlesByStructure']),
                    ...$config['localAssociationQuestionTitles'],
                ];
            $questionTitlesByFormReference[$formReference] = array_values(array: array_unique(
                array: $questionTitles
            ));
        }

        return $questionTitlesByFormReference;
    }

    /** @return array<int, list<string>> */
    private function getSeatAddressQuestionTitlesByFormReference(): array
    {
        $questionTitlesByFormReference = [];
        foreach (self::SEAT_ADDRESS_CONFIG_BY_FORM_REFERENCE as $formReference => $config) {
            $questionTitles = isset($config['questionTitles'])
                ? array_values(array: $config['questionTitles'])
                : [
                    ...array_values(array: $config['questionTitlesByStructure']),
                    ...$config['associationQuestionTitles'],
                ];
            $questionTitlesByFormReference[$formReference] = array_values(array: array_unique(
                array: $questionTitles
            ));
        }

        return $questionTitlesByFormReference;
    }

    /**
     * @param array<string, ValueResponse> $structureResponsesByQuestionTitle
     * @param array<string, ValueResponse> $projectOwnerResponsesByQuestionTitle
     * @param array<string, ValueResponse> $seatAddressResponsesByQuestionTitle
     * @param list<null|string>            $row
     * @param array<string, int>           $headerIndexes
     *
     * @return list<string>
     *
     * @throws \JsonException
     */
    private function updateProposalFromCsv(
        Proposal $proposal,
        ?ValueResponse $projectTypeResponse,
        ?ValueResponse $impactZoneResponse,
        array $structureResponsesByQuestionTitle,
        array $projectOwnerResponsesByQuestionTitle,
        array $seatAddressResponsesByQuestionTitle,
        array $row,
        array $headerIndexes
    ): array {
        $summary = $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'résumé');
        $partialReasons = [];
        if (
            !$this->restoreEstimation(
                proposal: $proposal,
                csvValue: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'subvention')
            )
        ) {
            $partialReasons[] = 'Estimation skipped (already set, conflict or invalid CSV value).';
        }
        if (
            $proposal->getProposalForm()->isUsingDistrict()
            && !$this->restoreDistrict(
                proposal: $proposal,
                csvValue: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'département')
            )
        ) {
            $partialReasons[] = 'District skipped (already set, conflict or invalid CSV value).';
        }
        if (
            !$this->restoreTheme(
                proposal: $proposal,
                csvValue: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'thématique')
            )
        ) {
            $partialReasons[] = 'Theme skipped (already set or invalid CSV value).';
        }
        if (
            !$this->restoreProjectType(
                proposal: $proposal,
                response: $projectTypeResponse,
                csvValue: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'type de projet')
            )
        ) {
            $partialReasons[] = 'Project type skipped (already set, conflict or invalid CSV value).';
        }
        if (
            !$this->restoreImpactZone(
                proposal: $proposal,
                response: $impactZoneResponse,
                csvValue: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: "zone d'impact")
            )
        ) {
            $partialReasons[] = 'Impact zone skipped (already set, conflict or invalid CSV value).';
        }
        if (
            !$this->restoreStructure(
                proposal: $proposal,
                responsesByQuestionTitle: $structureResponsesByQuestionTitle,
                csvProjectType: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'type de projet'),
                csvStructure: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'structure')
            )
        ) {
            $partialReasons[] = 'Structure skipped (already set, conflict or invalid CSV value).';
        }
        if (
            !$this->restoreProjectOwner(
                proposal: $proposal,
                responsesByQuestionTitle: $projectOwnerResponsesByQuestionTitle,
                csvProjectType: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'type de projet'),
                csvStructure: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'structure'),
                csvProjectOwner: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'porteur')
            )
        ) {
            $partialReasons[] = 'Project owner skipped (already set, conflict or invalid CSV value).';
        }
        if (
            !$this->restoreSeatAddress(
                proposal: $proposal,
                responsesByQuestionTitle: $seatAddressResponsesByQuestionTitle,
                csvProjectType: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'type de projet'),
                csvStructure: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'structure'),
                csvSeatAddress: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'adresse siège social')
            )
        ) {
            $partialReasons[] = 'Seat address skipped (already set, conflict or invalid CSV value).';
        }
        $proposal
            ->setTitle(title: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'nom du projet'))
            ->setSummary(summary: '' === $summary ? null : mb_substr(string: $summary, start: 0, length: self::SUMMARY_MAX_LENGTH))
            ->setBody(body: $this->formatBody(body: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'description')))
            ->setAddress(
                address: $this->formatAddress(
                    formattedAddress: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'adresse du projet'),
                    latitude: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'lat'),
                    longitude: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'long'),
                    geo: $this->getCsvValue(row: $row, headerIndexes: $headerIndexes, header: 'geo')
                )
            )
        ;

        return $partialReasons;
    }

    private function restoreEstimation(Proposal $proposal, string $csvValue): bool
    {
        if (null !== $proposal->getEstimation()) {
            return false;
        }

        $normalizedValue = str_replace(search: ',', replace: '.', subject: $csvValue);
        if (1 !== preg_match(pattern: '/^\d+(?:\.\d+)?$/D', subject: $normalizedValue)) {
            return false;
        }

        $proposal->setEstimation(estimation: (float) $normalizedValue);

        return true;
    }

    private function restoreDistrict(Proposal $proposal, string $csvValue): bool
    {
        $proposalForm = $proposal->getProposalForm();
        if (null !== $proposal->getDistrict()) {
            return false;
        }

        if (1 !== preg_match(pattern: '/^(75|77|78|91|92|93|94|95)\b/', subject: $csvValue, matches: $matches)) {
            return false;
        }

        $district = $this->proposalDistrictRepository->findDistrictByName(
            name: self::DISTRICT_NAMES_BY_DEPARTMENT[$matches[1]],
            form: $proposalForm
        );
        if (null === $district) {
            return false;
        }

        $proposal->setDistrict(district: $district, add: false);

        return true;
    }

    private function restoreTheme(Proposal $proposal, string $csvValue): bool
    {
        if (null !== $proposal->getTheme()) {
            return false;
        }

        $normalizedCsvValue = str_replace(search: '’', replace: "'", subject: $csvValue);
        $themeTitle = self::THEME_TITLES_BY_CSV_VALUE[$normalizedCsvValue] ?? null;
        if (null === $themeTitle) {
            return false;
        }

        $theme = $this->themeRepository->findOneWithTitle(term: $themeTitle);
        if (null === $theme) {
            return false;
        }

        $proposal->setTheme(theme: $theme);

        return true;
    }

    private function restoreProjectType(
        Proposal $proposal,
        ?ValueResponse $response,
        string $csvValue
    ): bool {
        $config = self::PROJECT_TYPE_CONFIG_BY_FORM_REFERENCE[
            $proposal->getProposalForm()->getReference()
        ] ?? null;
        if (
            null === $config
            || null === $response
            || $config['questionTitle'] !== $response->getQuestion()->getTitle()
        ) {
            return false;
        }

        $label = $config['labels'][$csvValue] ?? null;
        if (!$this->isValueResponseRestorable(response: $response) || null === $label) {
            return false;
        }

        $response->setValue(value: [
            'labels' => [$label],
            'other' => null,
        ]);

        return true;
    }

    private function restoreImpactZone(
        Proposal $proposal,
        ?ValueResponse $response,
        string $csvValue
    ): bool {
        $config = self::IMPACT_ZONE_CONFIG_BY_FORM_REFERENCE[
            $proposal->getProposalForm()->getReference()
        ] ?? null;
        if (
            null === $config
            || null === $response
            || '' === $csvValue
            || $config['questionTitle'] !== $response->getQuestion()->getTitle()
            || (!$this->isAnonymizedValueResponse(response: $response) && null !== $response->getValue())
        ) {
            return false;
        }

        if (isset($config['choiceLabels'])) {
            if (!\in_array(needle: $csvValue, haystack: $config['choiceLabels'], strict: true)) {
                return false;
            }

            $response->setValue(value: [
                'labels' => [$csvValue],
                'other' => null,
            ]);

            return true;
        }

        $response->setValue(value: $csvValue);

        return true;
    }

    /** @param array<string, ValueResponse> $responsesByQuestionTitle */
    private function restoreStructure(
        Proposal $proposal,
        array $responsesByQuestionTitle,
        string $csvProjectType,
        string $csvStructure
    ): bool {
        $config = self::STRUCTURE_CONFIG_BY_FORM_REFERENCE[
            $proposal->getProposalForm()->getReference()
        ] ?? null;
        $questionTitle = $config['questionTitles'][$csvProjectType] ?? null;
        $response = null === $questionTitle
            ? null
            : ($responsesByQuestionTitle[$questionTitle] ?? null);
        $label = $config['labels'][$csvStructure] ?? null;
        if (
            null === $response
            || null === $label
            || !$this->isValueResponseRestorable(response: $response)
        ) {
            return false;
        }

        $response->setValue(value: [
            'labels' => [$label],
            'other' => null,
        ]);

        return true;
    }

    /** @param array<string, ValueResponse> $responsesByQuestionTitle */
    private function restoreProjectOwner(
        Proposal $proposal,
        array $responsesByQuestionTitle,
        string $csvProjectType,
        string $csvStructure,
        string $csvProjectOwner
    ): bool {
        $config = self::PROJECT_OWNER_CONFIG_BY_FORM_REFERENCE[
            $proposal->getProposalForm()->getReference()
        ] ?? null;
        if (null === $config || '' === $csvProjectOwner) {
            return false;
        }

        if (isset($config['questionTitle'])) {
            $questionTitle = $config['questionTitle'];
        } elseif ('Grand projet' === $csvProjectType) {
            $questionTitle = $config['grandProjectQuestionTitle'];
        } elseif ('Projet local' === $csvProjectType) {
            $questionTitle = $config['localProjectQuestionTitlesByStructure'][$csvStructure] ?? null;
        } else {
            return false;
        }

        $response = null === $questionTitle
            ? null
            : ($responsesByQuestionTitle[$questionTitle] ?? null);
        if (null === $response) {
            return false;
        }

        $isEmptyAssociationResponseRestorable = 'Projet local' === $csvProjectType
            && 'Association' === $csvStructure
            && null === $response->getValue()
            && !$this->hasSetProjectOwnerResponse(
                responsesByQuestionTitle: $responsesByQuestionTitle,
                questionTitles: $config['localAssociationQuestionTitles']
            );
        if (
            !$this->isAnonymizedValueResponse(response: $response)
            && !$isEmptyAssociationResponseRestorable
        ) {
            return false;
        }

        $response->setValue(value: $csvProjectOwner);

        return true;
    }

    /** @param array<string, ValueResponse> $responsesByQuestionTitle */
    private function restoreSeatAddress(
        Proposal $proposal,
        array $responsesByQuestionTitle,
        string $csvProjectType,
        string $csvStructure,
        string $csvSeatAddress
    ): bool {
        $config = self::SEAT_ADDRESS_CONFIG_BY_FORM_REFERENCE[
            $proposal->getProposalForm()->getReference()
        ] ?? null;
        if (null === $config || '' === $csvSeatAddress) {
            return false;
        }

        if (isset($config['questionTitlesByStructure'])) {
            return $this->restoreConditionalSeatAddress(
                responsesByQuestionTitle: $responsesByQuestionTitle,
                config: $config,
                csvProjectType: $csvProjectType,
                csvStructure: $csvStructure,
                csvSeatAddress: $csvSeatAddress
            );
        }

        return $this->restoreSeatAddressLines(
            responsesByQuestionTitle: $responsesByQuestionTitle,
            questionTitles: $config['questionTitles'],
            formReference: $proposal->getProposalForm()->getReference(),
            csvSeatAddress: $csvSeatAddress
        );
    }

    /**
     * @param array<string, ValueResponse> $responsesByQuestionTitle
     * @param array<string, mixed>         $config
     */
    private function restoreConditionalSeatAddress(
        array $responsesByQuestionTitle,
        array $config,
        string $csvProjectType,
        string $csvStructure,
        string $csvSeatAddress
    ): bool {
        if ('Projet local' !== $csvProjectType) {
            return false;
        }

        $questionTitle = $config['questionTitlesByStructure'][$csvStructure] ?? null;
        $response = null === $questionTitle
            ? null
            : ($responsesByQuestionTitle[$questionTitle] ?? null);
        if (null === $response) {
            return false;
        }

        $isAssociation = 'Association' === $csvStructure;
        if (
            $isAssociation
            && $this->hasSetSeatAddressResponse(
                responsesByQuestionTitle: $responsesByQuestionTitle,
                questionTitles: $config['associationQuestionTitles']
            )
        ) {
            return false;
        }

        if (
            !$this->isAnonymizedValueResponse(response: $response)
            && (!$isAssociation || null !== $response->getValue())
        ) {
            return false;
        }

        $response->setValue(value: $csvSeatAddress);

        return true;
    }

    /**
     * @param array<string, ValueResponse> $responsesByQuestionTitle
     * @param array<string, string>        $questionTitles
     */
    private function restoreSeatAddressLines(
        array $responsesByQuestionTitle,
        array $questionTitles,
        int $formReference,
        string $csvSeatAddress
    ): bool {
        if (
            !$this->areSeatAddressResponsesRestorable(
                responsesByQuestionTitle: $responsesByQuestionTitle,
                questionTitles: array_values(array: $questionTitles)
            )
        ) {
            return false;
        }

        if (16 === $formReference) {
            $valuesByQuestionKey = ['city' => $csvSeatAddress];
        } else {
            $addressParts = $this->parseSeatAddress(csvSeatAddress: $csvSeatAddress);
            if (11 === $formReference && null === $addressParts) {
                return false;
            }
            $valuesByQuestionKey = null === $addressParts
                ? ['line3' => $csvSeatAddress]
                : [
                    'line3' => $addressParts['street'],
                    'postalCode' => $addressParts['postalCode'],
                    'city' => $addressParts['city'],
                ];
        }

        foreach ($questionTitles as $questionTitle) {
            $responsesByQuestionTitle[$questionTitle]->setValue(value: '');
        }
        foreach ($valuesByQuestionKey as $questionKey => $value) {
            $responsesByQuestionTitle[$questionTitles[$questionKey]]->setValue(value: $value);
        }

        return true;
    }

    /**
     * @param array<string, ValueResponse> $responsesByQuestionTitle
     * @param list<string>                 $questionTitles
     */
    private function areSeatAddressResponsesRestorable(
        array $responsesByQuestionTitle,
        array $questionTitles
    ): bool {
        $hasValueToRestore = false;
        foreach ($questionTitles as $questionTitle) {
            $response = $responsesByQuestionTitle[$questionTitle] ?? null;
            if (null === $response) {
                return false;
            }

            $value = $response->getValue();
            if ($this->isAnonymizedValueResponse(response: $response) || null === $value) {
                $hasValueToRestore = true;

                continue;
            }
            if ('' !== $value) {
                return false;
            }
        }

        return $hasValueToRestore;
    }

    /**
     * @param array<string, ValueResponse> $responsesByQuestionTitle
     * @param list<string>                 $questionTitles
     */
    private function hasSetSeatAddressResponse(
        array $responsesByQuestionTitle,
        array $questionTitles
    ): bool {
        foreach ($questionTitles as $questionTitle) {
            $response = $responsesByQuestionTitle[$questionTitle] ?? null;
            if (
                null !== $response
                && null !== $response->getValue()
                && '' !== $response->getValue()
                && !$this->isAnonymizedValueResponse(response: $response)
            ) {
                return true;
            }
        }

        return false;
    }

    /** @return null|array{street: string, postalCode: string, city: string} */
    private function parseSeatAddress(string $csvSeatAddress): ?array
    {
        if (
            1 !== preg_match(
                pattern: '/^(?:(?<street>.*?)\s+)?(?<postalCode>\d{5})\s+(?<city>.+)$/u',
                subject: $csvSeatAddress,
                matches: $matches
            )
        ) {
            return null;
        }

        return [
            'street' => trim(string: $matches['street']),
            'postalCode' => $matches['postalCode'],
            'city' => trim(string: $matches['city']),
        ];
    }

    /**
     * @param array<string, ValueResponse> $responsesByQuestionTitle
     * @param list<string>                 $questionTitles
     */
    private function hasSetProjectOwnerResponse(
        array $responsesByQuestionTitle,
        array $questionTitles
    ): bool {
        foreach ($questionTitles as $questionTitle) {
            $response = $responsesByQuestionTitle[$questionTitle] ?? null;
            if (
                null !== $response
                && null !== $response->getValue()
                && !$this->isAnonymizedValueResponse(response: $response)
            ) {
                return true;
            }
        }

        return false;
    }

    private function isValueResponseRestorable(ValueResponse $response): bool
    {
        if ($this->isAnonymizedValueResponse(response: $response)) {
            return true;
        }

        $value = $response->getValue();

        return \is_array(value: $value)
            && isset($value['labels'])
            && [] === $value['labels']
            && \array_key_exists(key: 'other', array: $value)
            && null === $value['other'];
    }

    private function isAnonymizedValueResponse(ValueResponse $response): bool
    {
        $value = $response->getValue();

        return \is_string(value: $value)
            && \in_array(
                needle: $value,
                haystack: ['Contenu supprimé à la demande de son auteur', 'deleted-content-by-author'],
                strict: true
            );
    }

    private function formatBody(string $body): ?string
    {
        if ('' === $body) {
            return null;
        }

        $formattedBody = '';
        $paragraphs = explode(separator: "\n\n", string: $body);
        $lastParagraphKey = array_key_last(array: $paragraphs);
        foreach ($paragraphs as $key => $paragraph) {
            $formattedBody .= '<p>' . nl2br(string: trim(string: $paragraph)) . '</p>';
            if ($key !== $lastParagraphKey) {
                $formattedBody .= '<br> ';
            }
        }

        return $formattedBody;
    }

    /**
     * @param list<array{
     *     rowNumber: int,
     *     reference: string,
     *     values: list<null|string>
     * }> $rows
     */
    private function writeBatchErrorLog(\SplFileObject $log, array $rows, \Throwable $exception): void
    {
        foreach ($rows as $row) {
            $this->writeLogEntry(
                log: $log,
                rowNumber: $row['rowNumber'],
                reference: $row['reference'],
                status: 'error',
                reason: $exception->getMessage()
            );
        }
    }

    /**
     * @param list<array{
     *     rowNumber: int,
     *     reference: string,
     *     values: list<null|string>
     * }> $rows
     * @param list<Proposal>              $proposals
     * @param array<string, list<string>> $partialReasonsByProposalReference
     */
    private function writeBatchLog(
        \SplFileObject $log,
        array $rows,
        array $proposals,
        array $partialReasonsByProposalReference
    ): void {
        $proposalsByReference = $this->indexProposalsByReference(proposals: $proposals);

        foreach ($rows as $row) {
            $proposal = $proposalsByReference[$row['reference']] ?? null;
            if (null === $proposal) {
                $this->writeLogEntry(
                    log: $log,
                    rowNumber: $row['rowNumber'],
                    reference: $row['reference'],
                    status: 'error',
                    reason: 'Proposal not found.'
                );
            } else {
                $partialReasons = $partialReasonsByProposalReference[$row['reference']];
                $this->writeLogEntry(
                    log: $log,
                    rowNumber: $row['rowNumber'],
                    reference: $row['reference'],
                    status: [] !== $partialReasons ? 'partial' : 'success',
                    reason: [] !== $partialReasons ? implode(separator: ' ', array: $partialReasons) : null
                );
            }
        }
    }

    private function disableAutomaticElasticsearchIndexation(): void
    {
        $this->entityManager->getEventManager()->removeEventListener(
            events: $this->elasticsearchDoctrineListener->getSubscribedEvents(),
            listener: $this->elasticsearchDoctrineListener
        );
    }

    private function writeLogEntry(
        \SplFileObject $log,
        int $rowNumber,
        string $reference,
        string $status,
        ?string $reason = null
    ): void {
        $entry = sprintf(
            'row: %d reference: %s [%s]',
            $rowNumber,
            $reference,
            $status
        );
        if (null !== $reason) {
            $entry .= sprintf(' reason: %s', $reason);
        }

        if (false === $log->fwrite(data: $entry . "\n")) {
            throw new \RuntimeException(message: 'Unable to write the log.');
        }
    }

    private function createLogFile(string $filePath): \SplFileObject
    {
        $logPath = \dirname(path: $filePath)
            . \DIRECTORY_SEPARATOR
            . pathinfo(path: $filePath, flags: \PATHINFO_FILENAME)
            . '.'
            . (new \DateTimeImmutable())->format(format: 'Y-m-d_H-i-s')
            . '.log';

        return new \SplFileObject(filename: $logPath, mode: 'w');
    }
}
