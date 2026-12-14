<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Command\Service\BatchProcessor;
use Capco\AppBundle\Command\Service\FilePathResolver\ContributionsFilePathResolver;
use Capco\AppBundle\Command\Utils\ExportUtils;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVersionVote;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\ExportHeaders;
use Capco\AppBundle\Enum\ExportVariantsEnum;
use Capco\AppBundle\GraphQL\Resolver\Argument\ArgumentUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\Opinion\OpinionUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\User\ContributorNameResolver;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Service\CsvDataFormatter;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Traits\SnapshotCommandTrait;
use Capco\AppBundle\Utils\Text;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Stopwatch\Stopwatch;
use Symfony\Contracts\Translation\TranslatorInterface;

class ExportConsultationGroupedCommand extends BaseExportCommand
{
    use SnapshotCommandTrait;

    public const STEP_FOLDER = 'consultation/';
    private const BATCH_SIZE = 100;

    private const HEADER_KEYS = [
        ExportHeaders::EXPORT_CONTRIBUTION_TYPE,
        ExportHeaders::EXPORT_CONTRIBUTION_AUTHOR_ID,
        ExportHeaders::EXPORT_PARTICIPANT_USERNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL,
        ExportHeaders::EXPORT_PARTICIPANT_CONSENT_INTERNAL_COMMUNICATION,
        ExportHeaders::EXPORT_PARTICIPANT_PHONE,
        ExportHeaders::EXPORT_PARTICIPANT_TYPE,
        ExportHeaders::EXPORT_PARTICIPANT_FIRSTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_LASTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME,
        ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH,
        ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS,
        ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE,
        ExportHeaders::EXPORT_PARTICIPANT_CITY,
        ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL,
        ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE,
        ExportHeaders::EXPORT_CONTRIBUTION_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_CONSULTATION_TITLE,
        ExportHeaders::EXPORT_CONTRIBUTION_SECTION_TITLE,
        ExportHeaders::EXPORT_CONTRIBUTION_TITLE,
        ExportHeaders::EXPORT_CONTRIBUTION_BODY_TEXT,
        ExportHeaders::EXPORT_CONTRIBUTION_URL,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_OK,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_MITIGE,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_NOK,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT_FOR,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT_AGAINST,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_RELATED_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_VOTES_VALUE,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_RELATED_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_TYPE,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_BODY,
        ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_URL,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_ID,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_TITLE,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_EXPLANATION,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_BODY_TEXT,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_OK,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_MITIGE,
        ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_NOK,
    ];

    private const EXPORT_CONTRIBUTION_TYPES = [
        Opinion::class => ExportHeaders::EXPORT_CONTRIBUTION_TYPE_OPINION,
        OpinionVote::class => ExportHeaders::EXPORT_CONTRIBUTION_TYPE_OPINION_VOTE,
        Argument::class => ExportHeaders::EXPORT_CONTRIBUTION_TYPE_ARGUMENT,
        OpinionVersion::class => ExportHeaders::EXPORT_CONTRIBUTION_TYPE_OPINION_VERSION,
        OpinionVersionVote::class => 'export_contribution_type_opinion_version_vote',
    ];

    protected static $defaultName = 'capco:export:consultation:grouped';

    public function __construct(
        ExportUtils $exportUtils,
        private readonly Manager $toggleManager,
        /** @phpstan-ignore-next-line */
        private readonly string $projectRootDir,
        private readonly Stopwatch $stopwatch,
        private readonly EntityManagerInterface $em,
        private readonly TranslatorInterface $translator,
        private readonly ContributorNameResolver $contributorNameResolver,
        private readonly ContributionsFilePathResolver $contributionsFilePathResolver,
        private readonly UserUrlResolver $userUrlResolver,
        private readonly CsvDataFormatter $csvDataFormatter,
        private readonly ConsultationStepRepository $consultationStepRepository,
        private readonly OpinionRepository $opinionRepository,
        private readonly OpinionUrlResolver $opinionUrlResolver,
        private readonly ArgumentUrlResolver $argumentUrlResolver,
        private readonly BatchProcessor $batchProcessor,
    ) {
        parent::__construct(exportUtils: $exportUtils);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->configureSnapshot();
        $this
            ->setDescription(
                description: 'Export Votes consultation contributions, contains only contributions from users validated accounts.'
            )
        ;
        $this->addOption(name: 'stepId', mode: InputOption::VALUE_REQUIRED, description: 'Only generate this step.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $style = new SymfonyStyle(input: $input, output: $output);

        if (!$input->getOption(name: 'force') && !$this->toggleManager->isActive(name: 'export')) {
            $style->error(message: 'Please enable "export" feature to run this command');

            return Command::FAILURE;
        }

        $this->stopwatch->start(name: 'export_consultation_grouped', category: 'Memory usage - Execution time');

        $consultationSteps = null;
        if ($input->getOption(name: 'stepId')) {
            $step = $this->consultationStepRepository->find(id: $input->getOption(name: 'stepId'));
            $consultationSteps = $step ? [$step] : [];
        }

        $stepCount = $consultationSteps ? \count(value: $consultationSteps) : $this->consultationStepRepository->count(criteria: []);

        if (0 === $stepCount) {
            $style->error(message: 'No consultation step found');

            return Command::SUCCESS;
        }

        $style->writeln(messages: sprintf('Found %d consultation(s)', $stepCount));
        $style->note(message: 'Starting the export.');

        $tableSummary = (new Table(output: $output))
            ->setHeaderTitle(title: 'Export contributions')
            ->setStyle(name: 'box-double')
            ->setHeaders(headers: ['Consultation', 'Contribution(s) exported', 'File path'])
        ;
        $delimiterOption = $input->getOption(name: 'delimiter');
        $delimiter = \is_string(value: $delimiterOption) && '' !== $delimiterOption
            ? $delimiterOption
            : self::DEFAULT_CSV_DELIMITER;

        $consultationSteps ??= $this->consultationStepRepository->findAllConsultations();

        foreach ($consultationSteps as $consultationStep) {
            $contributionCount = $this->processConsultationStep(consultationStep: $consultationStep, style: $style, delimiter: $delimiter);

            if ($contributionCount > 0) {
                $path = $this->contributionsFilePathResolver->getGroupedExportPath(step: $consultationStep);

                $tableSummary->addRows(rows: [
                    [$consultationStep->getTitle(), $contributionCount, $path],
                    new TableSeparator(),
                ]);

                $this->executeSnapshot(
                    input: $input,
                    output: $output,
                    id: self::STEP_FOLDER . $this->contributionsFilePathResolver->getFileName(
                        step: $consultationStep,
                        variant: ExportVariantsEnum::GROUPED
                    )
                );
            }

            $this->em->clear();
        }

        $tableSummary->render();

        $eventInfo = $this->stopwatch->stop(name: 'export_consultation_grouped')->__toString();
        $style->success(message: sprintf(
            "Command '%s' ended successfully. %s",
            self::$defaultName,
            $eventInfo
        ));

        return Command::SUCCESS;
    }

    private function processConsultationStep(
        ConsultationStep $consultationStep,
        SymfonyStyle $style,
        string $delimiter
    ): int {
        $opinionCount = $this->opinionRepository->getOpinionsByConsultationStepWithUserConfirmedCount(consultationStep: $consultationStep);

        if (0 === $opinionCount) {
            return 0;
        }

        $path = $this->contributionsFilePathResolver->getGroupedExportPath(step: $consultationStep);
        $this->ensureExportDirectory(filePath: $path);
        $handle = fopen(filename: $path, mode: 'w');

        if (!$handle) {
            throw new \RuntimeException(message: sprintf('Cannot open file for writing: %s', $path));
        }

        $translatedHeaderKeys = [];

        foreach (self::HEADER_KEYS as $key => $header) {
            $translatedHeaderKeys[$key] = $this->translator->trans(id: $header);
        }

        $this->writeUtf8Bom(handle: $handle);
        fputcsv(stream: $handle, fields: $translatedHeaderKeys, separator: $delimiter);

        $totalContributions = 0;
        $processed = 0;

        $opinions = $this->opinionRepository->getOpinionsByConsultationStepWithUserConfirmedIterator(consultationStep: $consultationStep);

        foreach ($opinions as $opinion) {
            if ($opinion->isTrashed()) {
                continue;
            }

            $contributions = $this->getAllContributionsFromOpinionByBatch(opinion: $opinion, style: $style);
            $totalContributions += \count(value: $contributions);

            foreach ($contributions as $contribution) {
                $opinionArray = $this->buildRowData(contribution: $contribution, consultationStep: $consultationStep);

                if ($opinionArray) {
                    fputcsv(stream: $handle, fields: array_values(array: $opinionArray), separator: $delimiter);
                }
            }

            ++$processed;

            if (0 === $processed % self::BATCH_SIZE) {
                $this->em->clear();
                $style->writeln(messages: sprintf('Processed %d opinions...', $processed));
            }
        }

        fclose(stream: $handle);

        return $totalContributions;
    }

    /**
     * @return null|array<string, mixed>
     */
    private function buildRowData(
        Argument|Opinion|OpinionVersion|OpinionVersionVote|OpinionVote $contribution,
        ConsultationStep $consultationStep
    ): ?array {
        $opinionArray = array_fill_keys(keys: self::HEADER_KEYS, value: null);
        $contributionTypeTitle = self::EXPORT_CONTRIBUTION_TYPES[$contribution::class];

        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_TYPE] = $this->translator->trans(id: $contributionTypeTitle);

        /** @var User $author */
        $author = $contribution->getAuthor();
        $opinionArray = $this->setParticipantData(opinionArray: $opinionArray, author: $author);

        return match ($contribution::class) {
            Opinion::class => $this->setProposalData(opinionArray: $opinionArray, opinion: $contribution, consultationStep: $consultationStep),
            OpinionVote::class => $this->setOpinionVoteData(opinionArray: $opinionArray, contribution: $contribution),
            OpinionVersionVote::class => $this->setOpinionVoteData(opinionArray: $opinionArray, contribution: $contribution),
            OpinionVersion::class => $this->setVersionData(opinionArray: $opinionArray, version: $contribution, consultationStep: $consultationStep),
            Argument::class => $this->setArgumentData(opinionArray: $opinionArray, argument: $contribution),
            default => null
        };
    }

    /**
     * @param array<string, mixed> $opinionArray
     *
     * @return array<string, mixed>
     */
    private function setProposalData(array $opinionArray, Opinion $opinion, ConsultationStep $consultationStep): array
    {
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ID] = $opinion->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_CONSULTATION_TITLE] = $consultationStep->getTitle();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_SECTION_TITLE] = $opinion->getOpinionType()?->getTitle();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_TITLE] = $opinion->getTitle();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_BODY_TEXT] = $opinion->getBodyText();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_URL] = $this->opinionUrlResolver->__invoke(contribution: $opinion);

        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT] = $this->getVoteCountPerOpinion(opinion: $opinion, consultationStep: $consultationStep);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_OK] = $this->getVoteCountPerOpinion(opinion: $opinion, consultationStep: $consultationStep, filterValue: OpinionVote::VOTE_OK);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_MITIGE] = $this->getVoteCountPerOpinion(opinion: $opinion, consultationStep: $consultationStep, filterValue: OpinionVote::VOTE_MITIGE);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_COUNT_NOK] = $this->getVoteCountPerOpinion(opinion: $opinion, consultationStep: $consultationStep, filterValue: OpinionVote::VOTE_NOK);

        $arguments = $opinion->getArguments();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT] = $this->getArgumentCountPerOpinion(arguments: $arguments, consultationStep: $consultationStep);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT_FOR] = $this->getArgumentCountPerOpinion(arguments: $arguments, consultationStep: $consultationStep, filterValue: Argument::TYPE_FOR);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_COUNT_AGAINST] = $this->getArgumentCountPerOpinion(arguments: $arguments, consultationStep: $consultationStep, filterValue: Argument::TYPE_AGAINST);

        return $opinionArray;
    }

    private function getVoteCountPerOpinion(Opinion $opinion, ConsultationStep $consultationStep, ?int $filterValue = null): int
    {
        $filterClosure = fn (OpinionVote $vote) => null !== $vote->getStep()
            && $vote->getStep()->getId() === $consultationStep->getId()
            && $vote->getIsAccounted()
            && (null === $filterValue || $vote->getValue() === $filterValue);

        return $opinion->getVotes()->filter(p: $filterClosure)->count();
    }

    private function getArgumentCountPerOpinion(
        Collection $arguments,
        ConsultationStep $consultationStep,
        ?int $filterValue = null
    ): int {
        $filterClosure = fn (Argument $argument) => null !== $argument->getStep()
            && $argument->getStep()->getId() === $consultationStep->getId()
            && $argument->isPublished()
            && !$argument->isTrashed()
            && (null === $filterValue || $argument->getType() === $filterValue);

        return $arguments->filter(p: $filterClosure)->count();
    }

    /**
     * @param array<string, mixed> $opinionArray
     *
     * @return array<string, mixed>
     */
    private function setVersionData(array $opinionArray, OpinionVersion $version, ConsultationStep $consultationStep): array
    {
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_ID] = $version->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_TITLE] = $version->getTitle();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_EXPLANATION] = Text::htmlToString(str: (string) $version->getComment());
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_BODY_TEXT] = $version->getBodyText();

        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT] = $this->getVoteCountPerOpinionVersion(opinionVersion: $version, consultationStep: $consultationStep);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_OK] = $this->getVoteCountPerOpinionVersion(opinionVersion: $version, consultationStep: $consultationStep, filterValue: OpinionVersionVote::VOTE_OK);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_MITIGE] = $this->getVoteCountPerOpinionVersion(opinionVersion: $version, consultationStep: $consultationStep, filterValue: OpinionVersionVote::VOTE_MITIGE);
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VERSIONS_VOTES_COUNT_NOK] = $this->getVoteCountPerOpinionVersion(opinionVersion: $version, consultationStep: $consultationStep, filterValue: OpinionVersionVote::VOTE_NOK);

        return $opinionArray;
    }

    /**
     * @param array<string, mixed> $opinionArray
     *
     * @return array<string, mixed>
     */
    private function setParticipantData(array $opinionArray, User $author): array
    {
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_AUTHOR_ID] = $author->getId();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_USERNAME] = $this->contributorNameResolver->resolveUsername(contributor: $author);
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_USER_EMAIL] = $author->getEmail();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_CONSENT_INTERNAL_COMMUNICATION] = $this->csvDataFormatter->getReadableBoolean(value: $author->isConsentInternalCommunication());
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_PHONE] = $author->getPhone();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_TYPE] = $author->getUserType()?->getName();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_FIRSTNAME] = $author->getFirstname();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_LASTNAME] = $author->getLastname();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_USAGE_FIRSTNAME] = $author->getUsageFirstname();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_USAGE_LASTNAME] = $author->getUsageLastname();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_DATE_OF_BIRTH] = $this->csvDataFormatter->getNullableDatetime(dateTime: $author->getDateOfBirth());
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_POSTAL_ADDRESS] = $author->getPostalAddress()?->getFormatted();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_ZIP_CODE] = $author->getZipCode();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_CITY] = $author->getCity();
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_PROFILE_URL] = $this->userUrlResolver->__invoke(user: $author);
        $opinionArray[ExportHeaders::EXPORT_PARTICIPANT_IDENTIFICATION_CODE] = $author->getUserIdentificationCode()?->getIdentificationCode();

        return $opinionArray;
    }

    /**
     * @param array<string, mixed> $opinionArray
     *
     * @return array<string, mixed>
     */
    private function setArgumentData(array $opinionArray, Argument $argument): array
    {
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_ID] = $argument->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_RELATED_ID] = $argument->getRelated()->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_TYPE] = $this->translator->trans(id: $argument->getTypeAsString());
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_BODY] = $argument->getBody();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_ARGUMENTS_URL] = $this->argumentUrlResolver->__invoke(argument: $argument);

        return $opinionArray;
    }

    /**
     * @param array<string, mixed> $opinionArray
     *
     * @return array<string, mixed>
     */
    private function setOpinionVoteData(array $opinionArray, OpinionVersionVote|OpinionVote $contribution): array
    {
        $voteTypesLabels = $contribution instanceof OpinionVersionVote
            ? OpinionVersionVote::$voteTypesLabels
            : OpinionVote::$voteTypesLabels;
        $voteValue = $voteTypesLabels[$contribution->getValue()];

        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_ID] = $contribution->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_RELATED_ID] = $contribution->getRelated()->getId();
        $opinionArray[ExportHeaders::EXPORT_CONTRIBUTION_VOTES_VALUE] = $this->translator->trans(id: $voteValue);

        return $opinionArray;
    }

    private function getVoteCountPerOpinionVersion(OpinionVersion $opinionVersion, ConsultationStep $consultationStep, ?int $filterValue = null): int
    {
        $filterClosure = fn (OpinionVersionVote $vote) => null !== $vote->getStep()
            && $vote->getStep()->getId() === $consultationStep->getId()
            && $vote->getIsAccounted()
            && (null === $filterValue || $vote->getValue() === $filterValue);

        return $opinionVersion->getVotes()->filter(p: $filterClosure)->count();
    }

    /**
     * @return Argument[]|Opinion[]|OpinionVersion[]|OpinionVersionVote[]|OpinionVote[]
     */
    private function getAllContributionsFromOpinionByBatch(Opinion $opinion, SymfonyStyle $style): array
    {
        /** @var OpinionVote[] $opinionVotes */
        $opinionVotes = $this->batchProcessor->processQueryInBatches(
            entityClass: OpinionVote::class,
            alias: 'ov',
            condition: 'ov.opinion = :opinion AND ov.published = true AND u.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $style,
            callback: null,
            conditionJoin: 'ov.user',
            aliasJoin: 'u',
        );

        /** @var Argument[] $opinionArguments */
        $opinionArguments = $this->batchProcessor->processQueryInBatches(
            entityClass: Argument::class,
            alias: 'a',
            condition: 'a.opinion = :opinion AND a.published = true AND a.trashedAt IS NULL AND au.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $style,
            callback: null,
            conditionJoin: 'a.author',
            aliasJoin: 'au',
        );

        /** @var OpinionVersion[] $opinionVersions */
        $opinionVersions = $this->batchProcessor->processQueryInBatches(
            entityClass: OpinionVersion::class,
            alias: 'ov',
            condition: 'ov.parent = :opinion AND ov.published = true AND ov.trashedAt IS NULL AND a.confirmationToken IS NULL',
            parameters: ['opinion' => $opinion],
            batchSize: 5000,
            output: $style,
            callback: null,
            conditionJoin: 'ov.author',
            aliasJoin: 'a',
        );

        $contributions = [[$opinion], $opinionVotes, $opinionArguments];

        /** @var array<Argument|Opinion|OpinionVersion|OpinionVersionVote|OpinionVote> $allContributions */
        $allContributions = [$opinion, ...$opinionVotes, ...$opinionArguments];
        foreach ($opinionVersions as $opinionVersion) {
            /** @var OpinionVersionVote[] $opinionVersionVotes */
            $opinionVersionVotes = $this->batchProcessor->processQueryInBatches(
                entityClass: OpinionVersionVote::class,
                alias: 'ovv',
                condition: 'ovv.opinionVersion = :opinionVersion AND ovv.published = true AND u.confirmationToken IS NULL',
                parameters: ['opinionVersion' => $opinionVersion],
                batchSize: 5000,
                output: $style,
                callback: null,
                conditionJoin: 'ovv.user',
                aliasJoin: 'u',
            );

            $contributions[] = [$opinionVersion];
            $contributions[] = $opinionVersionVotes;
            $allContributions[] = $opinionVersion;
            foreach ($opinionVersionVotes as $opinionVersionVote) {
                $allContributions[] = $opinionVersionVote;
            }
        }

        foreach ($contributions as $contributionType => $contributionArray) {
            $countContributionsByType = \count(value: $contributionArray);
            if (0 !== $countContributionsByType) {
                $style->writeln(messages: sprintf('Batch processing complete, processed %d %s.', $countContributionsByType, $contributionType));
            }
        }

        return $allContributions;
    }

    /**
     * Excel auto-detects UTF-8 when BOM is present.
     *
     * @param resource $handle
     */
    private function writeUtf8Bom($handle): void
    {
        fwrite(stream: $handle, data: "\xEF\xBB\xBF");
    }
}
