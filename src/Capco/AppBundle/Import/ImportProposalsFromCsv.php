<?php

namespace Capco\AppBundle\Import;

use Box\Spout\Common\Entity\Row;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Box\Spout\Reader\CSV\Reader;
use Box\Spout\Reader\CSV\RowIterator;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\District\ProposalDistrict;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Entity\Status;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Enum\MajorityVoteTypeEnum;
use Capco\AppBundle\GraphQL\Mutation\AddProposalsFromCsvMutation;
use Capco\AppBundle\GraphQL\Mutation\ProposalMutation;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Repository\ProposalCategoryRepository;
use Capco\AppBundle\Repository\ProposalDistrictRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\AppBundle\Repository\ThemeRepository;
use Capco\AppBundle\Service\SocialNetworksUrlSanitizer;
use Capco\AppBundle\Traits\TranslationTrait;
use Capco\AppBundle\Utils\Map;
use Capco\AppBundle\Utils\SpoutHelper;
use Capco\AppBundle\Utils\Text;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Maximal\Emoji\Detector;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ImportProposalsFromCsv
{
    use TranslationTrait;

    private const MIN_TITLE_LENGTH = 3;
    private const MAX_TITLE_LENGTH = 255;
    private const MIN_SUMMARY_LENGTH = 2;
    private const MAX_SUMMARY_LENGTH = 140;
    private const MIN_DESCRIPTION_LENGTH = 3;
    public bool $permissiveSocialNetworksUrl = false;
    private ?string $filePath = null;
    private ?string $delimiter = null;
    private ?ProposalForm $proposalForm = null;
    private array $customFields = [];
    private array $headers;
    private array $createdProposals = [];
    private int $importableProposals = 0;
    private array $badData = [];

    /** @var list<array{line: int, reason: string, field: ?string, expected: ?string, actual: ?string, duplicateOfLine: ?int}> */
    private array $lineErrors = [];

    /** @var array<int, int> */
    private array $duplicateOfLines = [];
    private array $mandatoryMissing = [];

    public function __construct(
        private readonly MediaManager $mediaManager,
        private readonly ProposalDistrictRepository $districtRepository,
        private readonly ProposalCategoryRepository $proposalCategoryRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly StatusRepository $statusRepository,
        private readonly UserRepository $userRepository,
        private readonly Map $map,
        private readonly EntityManagerInterface $om,
        private readonly ThemeRepository $themeRepository,
        private readonly Indexer $indexer,
        private readonly LoggerInterface $logger,
        private readonly TokenGenerator $tokenGenerator,
        private readonly ValidatorInterface $validator,
        // @phpstan-ignore property.onlyWritten (read by TranslationTrait)
        private readonly TranslatorInterface $translator,
        private readonly ?string $projectDir,
        private readonly SocialNetworksUrlSanitizer $socialNetworksUrlSanitizer
    ) {}

    public function setProposalForm(ProposalForm $proposalForm): void
    {
        $this->proposalForm = $proposalForm;
    }

    public function setFilePath(string $filePath): void
    {
        $this->filePath = $filePath;
    }

    public function setDelimiter(string $delimiter): void
    {
        $this->delimiter = $delimiter;
    }

    public function setCustomFields(array $customFields): void
    {
        $this->customFields = $customFields;
    }

    public function import(
        bool $dryRun = true,
        bool $skipDuplicateLines = true,
        bool $isCli = true,
        ?OutputInterface $output = null
    ): array {
        $this->setCustomFields(customFields: $this->proposalForm->getCustomFields(isCliModel: $isCli));
        $this->headers = array_flip(
            array: array_merge($this->proposalForm->getFieldsUsed(isCliModel: $isCli), $this->customFields)
        );
        $reader = $this->getRecords();

        /** @var RowIterator $rows */
        $rows = $reader
            ->getSheetIterator()
            ->current()
            ->getRowIterator()
        ;
        $rows->rewind();
        $countRows = iterator_count(iterator: $rows);
        if (!$isCli && $countRows > AddProposalsFromCsvMutation::MAX_LINES) {
            throw new \RuntimeException(message: AddProposalsFromCsvMutation::TOO_MUCH_LINES);
        }

        if ($countRows < 2) {
            throw new \RuntimeException(message: AddProposalsFromCsvMutation::EMPTY_FILE);
        }
        $rows->rewind();

        if (!$this->isValidHeaders(fileHeader: $rows->current()->toArray())) {
            if ($isCli) {
                $missing = $this->getMissingHeaders(fileHeaders: $rows->current()->toArray());
                $headersJoined = implode(separator: ',', array: $rows->current()->toArray());

                $exceptionMessage = sprintf(
                    \PHP_EOL . 'file %s '
                    . \PHP_EOL . '%s missing headers: %s '
                    . \PHP_EOL . 'Expected headers: %s '
                    . \PHP_EOL . 'Filled headers: %s '
                    . \PHP_EOL . 'Total rows: %s ',
                    $this->filePath,
                    \count(value: $missing),
                    implode(separator: ', ', array: $missing),
                    implode(separator: ',', array: array_keys(array: $this->headers)),
                    $headersJoined,
                    $countRows
                );

                throw new \RuntimeException(message: $exceptionMessage);
            }

            throw new \RuntimeException(message: AddProposalsFromCsvMutation::BAD_DATA_MODEL);
        }

        $associativeRowsWithHeaderLine = $this->getAssociativeRowsColumns(reader: $reader);
        if (empty($this->proposalForm->getStep())) {
            throw new \RuntimeException(message: 'STEP_NOT_FOUND');
        }
        $duplicateLinesToBeSkipped = $skipDuplicateLines
            ? $this->getDuplicates(rows: $associativeRowsWithHeaderLine)
            : [];
        foreach ($duplicateLinesToBeSkipped as $line) {
            $this->addLineError(line: $line, reason: 'DUPLICATE', field: 'title', expected: 'unique', actual: null, duplicateOfLine: $this->duplicateOfLines[$line] ?? null);
        }

        $progress = null;
        if ($output) {
            $progress = new ProgressBar(output: $output, max: $countRows - 1);
            $progress->start();
        }
        $this->importableProposals = 0;
        $this->loopRows(
            rows: $associativeRowsWithHeaderLine,
            duplicateLinesToBeSkipped: $duplicateLinesToBeSkipped,
            dryRun: $dryRun,
            isCli: $isCli,
            progressBar: $progress
        );

        if (!$dryRun && !empty($this->createdProposals)) {
            try {
                foreach ($this->createdProposals as $proposal) {
                    $this->om->persist($proposal);
                }
                $this->om->flush();

                foreach ($this->createdProposals as $proposal) {
                    $this->indexer->index(entityFQN: Proposal::class, identifier: $proposal->getId());
                }
                $this->indexer->finishBulk();

                if ($output) {
                    $progress->finish();
                }
            } catch (\RuntimeException $e) {
                $this->logger->error(message: 'Error when flushing proposals : ' . $e->getMessage());

                throw $e;
            }
        }

        return [
            'importedProposals' => !$dryRun && !empty($this->createdProposals) ? $this->createdProposals : [],
            'importableProposals' => $this->importableProposals,
            'badLines' => $this->badData,
            'lineErrors' => $this->lineErrors,
            'duplicates' => array_values(array: $duplicateLinesToBeSkipped),
            'mandatoryMissing' => $this->mandatoryMissing,
            'errorCode' => null,
        ];
    }

    // TODO MEDIA Question
    public function checkIfCustomQuestionResponseIsValid(array $row, int $key): bool
    {
        foreach ($this->customFields as $questionTitle) {
            $question = $this->proposalForm->getQuestionByTitle(title: $questionTitle);

            switch ($question->getType()) {
                case AbstractQuestion::QUESTION_TYPE_SELECT:
                case AbstractQuestion::QUESTION_TYPE_RADIO:
                case AbstractQuestion::QUESTION_TYPE_BUTTON:
                    if (
                        $question instanceof MultipleChoiceQuestion
                        && (($question->isRequired() || !empty($row[$questionTitle]))
                            && !$question->isChoiceValid(choiceToFind: trim(string: (string) $row[$questionTitle]))
                            && !$question->isOtherAllowed())
                    ) {
                        $this->addBadDataError(line: $key, reason: 'INVALID_CUSTOM_FIELD', field: $questionTitle, expected: 'valid choice');
                        $this->logger->error(
                            message: sprintf(
                                'bad data for question %s in line %d with value %s',
                                trim(string: (string) $questionTitle),
                                $key,
                                $row[$questionTitle]
                            )
                        );

                        return false;
                    }

                    break;

                case AbstractQuestion::QUESTION_TYPE_NUMBER:
                    if (!empty($row[$questionTitle]) && !is_numeric(value: $row[$questionTitle])) {
                        $this->addBadDataError(line: $key, reason: 'INVALID_CUSTOM_FIELD', field: $questionTitle, expected: 'number', actual: $row[$questionTitle]);
                        $this->logger->error(
                            message: sprintf(
                                'bad data for question %s in line %d with value %s',
                                trim(string: (string) $questionTitle),
                                $key,
                                $row[$questionTitle]
                            )
                        );

                        return false;
                    }

                    break;

                case AbstractQuestion::QUESTION_TYPE_MAJORITY_DECISION:
                    if (!empty($row[$questionTitle])) {
                        $majorityJudgementKeys = MajorityVoteTypeEnum::getI18nKeys();
                        $csvValue = ucfirst(string: strtolower(string: (string) $row[$questionTitle]));
                        $translationExist = $this->doesTranslationExist(translation: $csvValue);
                        $translationsFlipped = array_flip(array: $this->getAllTranslationKey());
                        if (
                            !$translationExist
                            || !\in_array(needle: $translationsFlipped[$csvValue], haystack: $majorityJudgementKeys)
                        ) {
                            $this->addBadDataError(line: $key, reason: 'INVALID_CUSTOM_FIELD', field: $questionTitle, expected: 'valid choice');
                            $this->logger->error(
                                message: sprintf(
                                    'bad data for question %s in line %d with value %s',
                                    trim(string: (string) $questionTitle),
                                    $key,
                                    $row[$questionTitle]
                                )
                            );

                            return false;
                        }
                    }
            }
        }

        return true;
    }

    private function getRecords(): Reader
    {
        /** @var Reader $reader */
        $reader = ReaderEntityFactory::createCSVReader();
        $reader->setFieldDelimiter(fieldDelimiter: $this->delimiter ?? ';');
        $reader->open(filePath: $this->projectDir . $this->filePath);

        return $reader;
    }

    private function getAssociativeRowsColumns(Reader $reader): array
    {
        $rowWithHeaderKeys = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            // Initialize SpoutHelper with the current Sheet and       the row number which contains the header
            $spoutHelper = new SpoutHelper(sheet: $sheet, headerRowNumber: 1);

            foreach ($sheet->getRowIterator() as $row) {
                // Get the indexed array with col name as key and col val as value`
                $rowWithHeaderKeys[] = $spoutHelper->rowWithFormattedHeaders(rowArray: $row->toArray());
            }
        }

        return $rowWithHeaderKeys;
    }

    private function isValidRow(array $row, array $mandatoryMissing, int $key): array
    {
        $fields = $this->proposalForm->getMandatoryFieldsUsed();
        foreach ($fields as $field => $mandatory) {
            if ($mandatory && empty($row[$field])) {
                $mandatoryMissing = $this->incrementBadData(badData: $mandatoryMissing, line: $key);
                $this->addLineError(line: $key, reason: 'MISSING_MANDATORY_FIELD', field: $field, expected: 'required');
            }
        }

        return $mandatoryMissing;
    }

    private function isValidHeaders(array $fileHeader): bool
    {
        return array_flip(array: $fileHeader) === $this->headers;
    }

    private function getMissingHeaders(array $fileHeaders): array
    {
        $fileHeaders = array_flip(array: $fileHeaders);
        $missingHeaders = [];
        foreach ($this->headers as $requestedHeader) {
            if (!\in_array(needle: $requestedHeader, haystack: $fileHeaders)) {
                $missingHeaders[] = $requestedHeader;
            }
        }

        return $missingHeaders;
    }

    private function setProposalReferenceAndModerationToken(Proposal $proposal): void
    {
        /** @var ProposalFormRepository $proposalFormRepository */
        $proposalFormRepository = $this->om->getRepository(ProposalForm::class);
        $proposal->setReference(reference: $proposalFormRepository->allocateNextProposalReference(formId: $proposal->getProposalForm()->getId()));
        $token = $this->tokenGenerator->generateToken();
        $proposal->setModerationToken(token: $token);
    }

    /**
     * @return list<int>
     */
    private function getDuplicates(array $rows): array
    {
        $duplicateLinesToBeSkipped = [];
        $proposals = [];

        /** @var Row $row */
        foreach ($rows as $key => $row) {
            ++$key;
            if (1 === $key) {
                continue;
            }
            $current = [$row['title'], $row['author']];
            if (\in_array(needle: $current, haystack: $proposals)) {
                $duplicateLinesToBeSkipped[] = $key;
                $this->duplicateOfLines[$key] = array_search(needle: $current, haystack: $proposals, strict: true) + 2;
            } elseif (
                $this->proposalRepository->getProposalByEmailAndTitleOnProposalForm(
                    title: trim(string: (string) $row['title']),
                    authorEmail: trim(string: (string) $row['author']),
                    proposalForm: $this->proposalForm
                ) > 0
            ) {
                $duplicateLinesToBeSkipped[] = $key;
            }
            $proposals[] = $current;
        }

        return $duplicateLinesToBeSkipped;
    }

    private function loopRows(
        array $rows,
        array $duplicateLinesToBeSkipped,
        bool $dryRun = true,
        bool $isCli = false,
        ?ProgressBar $progressBar = null
    ): void {
        foreach ($rows as $key => $row) {
            if ($progressBar) {
                $progressBar->advance();
            }
            $isCurrentLineFail = false;
            // array start at 0, csv start at 1
            ++$key;
            // skip header
            if (1 === $key) {
                continue;
            }
            if (\in_array(needle: $key, haystack: $duplicateLinesToBeSkipped)) {
                continue;
            }

            // if row is not valid
            $this->mandatoryMissing = $this->isValidRow(row: $row, mandatoryMissing: $this->mandatoryMissing, key: $key);
            if (!empty($this->mandatoryMissing[$key])) {
                $this->logger->error(
                    message: sprintf(
                        '%d fields mandatory are missing in line %d',
                        $this->mandatoryMissing[$key],
                        $key
                    )
                );

                $isCurrentLineFail = true;
            }

            if ($this->permissiveSocialNetworksUrl) {
                $row = $this->socialNetworksUrlSanitizer->sanitize(row: $row);
            }

            try {
                foreach ($row as &$column) {
                    if (Detector::containsEmoji(string: $column)) {
                        $column = Detector::removeEmoji(string: $column);
                    }
                }
                if (!$this->hasValidTextLengths(row: $row, key: $key)) {
                    $isCurrentLineFail = true;
                }
                [
                    'isCurrentLineFail' => $isCurrentLineFail,
                    'author' => $author,
                    'category' => $category,
                    'theme' => $theme,
                    'district' => $district,
                    'media' => $media,
                    'status' => $status,
                    'address' => $address,
                ] = $this->verifyData(row: $row, dryRun: $dryRun, isCli: $isCli, isCurrentLineFail: $isCurrentLineFail, key: $key);
            } catch (\Exception $exception) {
                $this->logger->error(message: $exception->getMessage());

                throw $exception;
            }
            if (!$dryRun && !$isCurrentLineFail && $author) {
                $this->createdProposals[$key] = $this->createProposal(
                    row: $row,
                    author: $author,
                    district: $district,
                    status: $status,
                    theme: $theme,
                    category: $category,
                    media: $media,
                    address: $address
                );
            } elseif ($dryRun && $author && !$isCurrentLineFail) {
                ++$this->importableProposals;
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function verifyData(
        array $row,
        bool $dryRun,
        bool $isCli,
        bool $isCurrentLineFail,
        int $key
    ): array {
        $address = $category = $media = $theme = $district = null;
        $status = $this->proposalForm->getStep()->getDefaultStatus();

        if ($this->proposalForm->getUsingAddress() && !empty($row['address'])) {
            if (Text::isJSON(value: $row['address'])) {
                $address = json_decode(json: (string) $row['address'], associative: true);
                if (!isset($address[0]['address_components'])) {
                    $isCurrentLineFail = true;
                    $this->addBadDataError(line: $key, reason: 'INVALID_ADDRESS', field: 'address', expected: 'valid address');
                    $this->logger->error(message: 'bad data address in line ' . $key);
                }
                $address = $row['address'];
            } else {
                $address = $this->map->getFormattedAddress(address: $row['address']);
                if (!$address) {
                    $isCurrentLineFail = true;
                    $this->addBadDataError(line: $key, reason: 'INVALID_ADDRESS', field: 'address', expected: 'valid address');
                    $this->logger->error(message: sprintf('bad data address in line %s: "%s"', $key, $row['address']));
                }
            }
        }
        if ($this->proposalForm->isUsingDistrict() && !empty($row['district'])) {
            if (
                !($district = $this->districtRepository->findDistrictByName(
                    name: trim(string: (string) $row['district']),
                    form: $this->proposalForm
                ))
            ) {
                $isCurrentLineFail = true;
                $this->addBadDataError(line: $key, reason: 'INVALID_DISTRICT', field: 'district', expected: 'existing district', actual: $row['district']);
                $this->logger->error(message: 'bad data district in line ' . $key);
            }
        }
        if (isset($row['status']) && !empty($row['status'])) {
            if (
                !($status = $this->statusRepository->findOneBy(criteria: [
                    'name' => trim(string: (string) $row['status']),
                    'step' => $this->proposalForm->getStep(),
                ]))
            ) {
                $isCurrentLineFail = true;
                $this->addBadDataError(line: $key, reason: 'INVALID_STATUS', field: 'status', expected: 'existing status', actual: $row['status']);
                $this->logger->error(message: 'bad data statute in line ' . $key);
            }
        }
        if ($this->proposalForm->isUsingThemes() && !empty($row['theme'])) {
            $theme = str_replace(search: '’', replace: "'", subject: trim(string: (string) $row['theme']));
            if (!($theme = $this->themeRepository->findOneWithTitle(term: $theme))) {
                $this->addBadDataError(line: $key, reason: 'INVALID_THEME', field: 'theme', expected: 'existing theme', actual: $row['theme']);
                $isCurrentLineFail = true;
                $this->logger->error(message: 'bad data theme in line ' . $key . ' : ' . $theme);
            }
        }
        if ($this->proposalForm->isUsingCategories() && !empty($row['category'])) {
            if (
                !($category = $this->proposalCategoryRepository->findOneBy(criteria: [
                    'name' => trim(string: (string) $row['category']),
                    'form' => $this->proposalForm,
                ]))
            ) {
                $this->addBadDataError(line: $key, reason: 'INVALID_CATEGORY', field: 'category', expected: 'existing category', actual: $row['category']);
                $isCurrentLineFail = true;
                $this->logger->error(
                    message: sprintf(
                        'bad data category in line %d, for category %s',
                        $key,
                        trim(string: (string) $row['category'])
                    )
                );
            }
        }
        if (!($author = $this->userRepository->findOneByEmail(email: trim(string: (string) $row['author'])))) {
            $this->addBadDataError(line: $key, reason: 'INVALID_AUTHOR', field: 'author', expected: 'existing user', actual: $row['author']);
            $isCurrentLineFail = true;
            $this->logger->error(message: 'bad data author in line ' . $key);
        }
        if ($this->proposalForm->isUsingIllustration() && !empty($row['media_url']) && $isCli) {
            if (!($media = $this->getMedia(url: $row['media_url'], dryRun: $dryRun))) {
                $this->addBadDataError(line: $key, reason: 'INVALID_MEDIA_URL', field: 'media_url', expected: 'valid URL');
                $isCurrentLineFail = true;
                $this->logger->error(message: 'bad data media_url in line ' . $key);
            }
        }
        if (
            $this->proposalForm->isUsingAnySocialNetworks()
            && !$this->proposalForm->checkIfSocialNetworksAreGood(row: $row, validator: $this->validator)
        ) {
            $this->addBadDataError(line: $key, reason: 'INVALID_SOCIAL_NETWORK_URL', field: 'social_networks', expected: 'valid URL');
            $isCurrentLineFail = true;
            $this->logger->error(message: 'bad data social_networks_url in line ' . $key);
        }
        if (
            \count(value: $this->customFields) > 0
            && !$this->checkIfCustomQuestionResponseIsValid(row: $row, key: $key)
        ) {
            $isCurrentLineFail = true;
        }
        if (!empty($row['cost']) && !is_numeric(value: $row['cost'])) {
            $this->addBadDataError(line: $key, reason: 'INVALID_COST', field: 'cost', expected: 'number', actual: $row['cost']);
            $isCurrentLineFail = true;
            $this->logger->error(message: 'bad data cost in line ' . $key);
        }

        return compact(
            'isCurrentLineFail',
            'author',
            'media',
            'category',
            'theme',
            'district',
            'address',
            'status'
        );
    }

    private function incrementBadData(array $badData, int $line): array
    {
        if (isset($badData[$line])) {
            ++$badData[$line];
        } else {
            $badData[$line] = 1;
        }

        return $badData;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hasValidTextLengths(array $row, int $key): bool
    {
        $isValid = true;

        if (!$this->hasLengthBetween(value: $row['title'], minimum: self::MIN_TITLE_LENGTH, maximum: self::MAX_TITLE_LENGTH)) {
            $this->addBadDataError(
                line: $key,
                reason: mb_strlen(string: (string) $row['title']) < self::MIN_TITLE_LENGTH ? 'TITLE_TOO_SHORT' : 'TITLE_TOO_LONG',
                field: 'title',
                expected: sprintf('%d..%d characters', self::MIN_TITLE_LENGTH, self::MAX_TITLE_LENGTH),
                actual: (string) mb_strlen(string: (string) $row['title'])
            );
            $isValid = false;
        }

        if (
            $this->proposalForm->getUsingSummary()
            && !empty($row['summary'])
            && !$this->hasLengthBetween(
                value: $row['summary'],
                minimum: self::MIN_SUMMARY_LENGTH,
                maximum: self::MAX_SUMMARY_LENGTH
            )
        ) {
            $this->addBadDataError(
                line: $key,
                reason: mb_strlen(string: (string) $row['summary']) < self::MIN_SUMMARY_LENGTH ? 'SUMMARY_TOO_SHORT' : 'SUMMARY_TOO_LONG',
                field: 'summary',
                expected: sprintf('%d..%d characters', self::MIN_SUMMARY_LENGTH, self::MAX_SUMMARY_LENGTH),
                actual: (string) mb_strlen(string: (string) $row['summary'])
            );
            $isValid = false;
        }

        if (
            $this->proposalForm->getUsingDescription()
            && $this->proposalForm->getDescriptionMandatory()
            && !$this->hasLengthBetween(value: $row['body'], minimum: self::MIN_DESCRIPTION_LENGTH)
        ) {
            $this->addBadDataError(
                line: $key,
                reason: 'DESCRIPTION_TOO_SHORT',
                field: 'body',
                expected: sprintf('%d characters minimum', self::MIN_DESCRIPTION_LENGTH),
                actual: (string) mb_strlen(string: (string) $row['body'])
            );
            $isValid = false;
        }

        if (!$isValid) {
            $this->logger->error(message: 'invalid text length in line ' . $key);
        }

        return $isValid;
    }

    private function addBadDataError(
        int $line,
        string $reason,
        ?string $field = null,
        ?string $expected = null,
        ?string $actual = null
    ): void {
        $this->badData = $this->incrementBadData(badData: $this->badData, line: $line);
        $this->addLineError(line: $line, reason: $reason, field: $field, expected: $expected, actual: $actual);
    }

    private function addLineError(
        int $line,
        string $reason,
        ?string $field = null,
        ?string $expected = null,
        ?string $actual = null,
        ?int $duplicateOfLine = null
    ): void {
        $this->lineErrors[] = compact('line', 'reason', 'field', 'expected', 'actual', 'duplicateOfLine');
    }

    private function hasLengthBetween(string $value, int $minimum, ?int $maximum = null): bool
    {
        $length = mb_strlen(string: $value);

        return $length >= $minimum && (null === $maximum || $length <= $maximum);
    }

    private function getMedia(?string $url, $dryRun = false): ?Media
    {
        if ($url && filter_var(value: $url, filter: \FILTER_VALIDATE_URL)) {
            $arrContextOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ];

            $mediaBinaryFile = @file_get_contents(
                filename: $url,
                use_include_path: false,
                context: stream_context_create(options: $arrContextOptions)
            );
            if (!$mediaBinaryFile) {
                $this->logger->error(message: 'Error on get file ' . $url);

                return null;
            }
            $fileUrl = explode(separator: '/', string: $url);
            $mediaName = end(array: $fileUrl);
            $filePath = '/tmp/' . $mediaName;
            if (!file_put_contents(filename: $filePath, data: $mediaBinaryFile)) {
                $this->logger->error(message: 'Error on create file ' . $filePath);
            }

            return $this->mediaManager->createImageFromPath(path: $filePath, mediaName: $mediaName, dryRun: $dryRun);
        }

        return null;
    }

    private function createProposal(
        array $row,
        User $author,
        ?ProposalDistrict $district,
        ?Status $status,
        ?Theme $theme,
        ?ProposalCategory $category,
        ?Media $media,
        ?string $address
    ): Proposal {
        $proposal = (new Proposal())
            ->setTitle(title: $row['title'])
            ->setAuthor(author: $author)
            ->setProposalForm(proposalForm: $this->proposalForm)
            ->setDistrict(district: $district)
            ->setStatus(status: $status)
            ->setTheme(theme: $theme)
            ->setMedia(media: $media)
            ->setPublishedAt(publishedAt: new \DateTime())
        ;
        if (isset($row['cost']) && is_numeric(value: $row['cost'])) {
            $proposal->setEstimation(estimation: $row['cost']);
        }
        if ($this->proposalForm->getUsingAddress() && $address) {
            $proposal->setAddress(address: $address);
        }
        if (
            $this->proposalForm->isUsingEstimation()
            && !empty($row['estimation'])
            && is_numeric(value: $row['estimation'])
        ) {
            $proposal->setEstimation(estimation: (float) $row['estimation']);
        }

        if ($this->proposalForm->isUsingCategories()) {
            $proposal->setCategory(category: $category);
        }

        if ($this->proposalForm->getUsingSummary() && !empty($row['summary'])) {
            $proposal->setSummary(summary: $row['summary']);
        }
        if ($this->proposalForm->getUsingDescription() && !empty($row['body'])) {
            $paragraphs = explode(separator: "\n\n", string: (string) $row['body']);
            $lastParagraphKey = array_key_last(array: $paragraphs);
            $body = '';
            foreach ($paragraphs as $key => $paragraph) {
                $body .= '<p>' . nl2br(string: trim(string: $paragraph)) . '</p>';

                if ($key !== $lastParagraphKey) {
                    $body .= '<br> ';
                }
            }

            $proposal->setBody(body: $body);
        }

        if ($this->proposalForm->isUsingAnySocialNetworks()) {
            ProposalMutation::hydrateSocialNetworks(
                values: $row,
                proposal: $proposal,
                proposalForm: $this->proposalForm,
                create: true,
                unsetValue: false
            );
        }
        $this->setProposalReferenceAndModerationToken(proposal: $proposal);

        if (\count(value: $this->customFields) > 0) {
            foreach ($this->customFields as $questionTitle) {
                $question = $this->proposalForm->getQuestionByTitle(title: $questionTitle);
                $response = new ValueResponse();
                $value = trim(string: (string) $row[$questionTitle]) ?? '';
                if (
                    $question instanceof MultipleChoiceQuestion
                    && \in_array(needle: $question->getType(), haystack: [
                        AbstractQuestion::QUESTION_TYPE_RADIO,
                        AbstractQuestion::QUESTION_TYPE_BUTTON,
                    ])
                ) {
                    $value = sprintf(
                        '{"labels":["%s"], "other": null}',
                        trim(string: (string) $row[$questionTitle]) ?? ''
                    );
                    if (!$question->isChoiceValid(choiceToFind: $value)) {
                        if ($question->isOtherAllowed()) {
                            $value = sprintf(
                                '{"labels":[], "other": "%s"}',
                                trim(string: (string) $row[$questionTitle]) ?? ''
                            );
                        }
                    }
                } elseif ($question instanceof SimpleQuestion) {
                    if ('number' === $question->getInputType()) {
                        $value = (float) trim(string: (string) $row[$questionTitle]);
                    } elseif (
                        AbstractQuestion::QUESTION_TYPE_MAJORITY_DECISION
                            === $question->getType()
                        && !empty($row[$questionTitle])
                    ) {
                        $csvValue = ucfirst(string: strtolower(string: (string) $row[$questionTitle]));
                        $translationsFlipped = array_flip(array: $this->getAllTranslationKey());
                        $csvKeyFromValue = $translationsFlipped[$csvValue];
                        $value = MajorityVoteTypeEnum::getCodeFromTranslationKey(translationKey: $csvKeyFromValue);
                    }
                }

                $response = $response->setQuestion(question: $question)->setValue($value);
                $proposal->addResponse(response: $response);
            }
        }

        return $proposal;
    }
}
