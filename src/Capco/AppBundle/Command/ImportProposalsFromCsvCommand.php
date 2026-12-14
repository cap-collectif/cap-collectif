<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Entity\Row;
use Box\Spout\Common\Exception\IOException;
use Box\Spout\Common\Exception\UnsupportedTypeException;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Box\Spout\Reader\CSV\Reader;
use Box\Spout\Reader\CSV\RowIterator;
use Box\Spout\Reader\CSV\Sheet;
use Box\Spout\Reader\Exception\ReaderNotOpenedException;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Manager\MediaManager;
use Capco\AppBundle\Repository\ProposalCategoryRepository;
use Capco\AppBundle\Repository\ProposalDistrictRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\StatusRepository;
use Capco\AppBundle\Utils\Map;
use Capco\AppBundle\Utils\Text;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class ImportProposalsFromCsvCommand extends Command
{
    protected const HEADERS = [
        'name',
        'author',
        'district_name',
        'address',
        'collect_status',
        'estimation',
        'category',
        'summary',
        'body',
        'proposal_illustration',
    ];

    protected static $defaultName = 'capco:import:proposals-from-csv';

    protected ?string $filePath = null;
    protected ?string $delimiter = null;
    protected ?ProposalForm $proposalForm = null;
    protected ?array $questionsMap = null;
    protected array $newUsersMap;
    protected array $customFields = [];
    protected array $headers;

    public function __construct(
        protected MediaManager $mediaManager,
        protected ProposalDistrictRepository $districtRepository,
        protected ProposalCategoryRepository $proposalCategoryRepository,
        protected ProposalFormRepository $proposalFormRepository,
        protected StatusRepository $statusRepository,
        protected UserRepository $userRepository,
        protected Map $map,
        protected EntityManagerInterface $om,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure(): void
    {
        $this->setDescription(description: 'Import proposals from CSV file with specified proposal form id')
            ->addArgument(
                name: 'filePath',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addArgument(
                name: 'proposal-form',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the proposal form id where you want to import proposals.'
            )
            ->addArgument(
                name: 'illustrations-path',
                mode: InputArgument::OPTIONAL,
                description: 'Please provide the path where are located illustrations (if any)'
            )
            ->addOption(
                name: 'illustrations',
                shortcut: 'il',
                mode: InputOption::VALUE_NONE,
                description: 'Does the csv has illustrations path ?'
            )
            ->addOption(
                name: 'delimiter',
                shortcut: 'd',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'Delimiter used in csv',
                default: ';'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): ?int
    {
        return $this->import(input: $input, output: $output);
    }

    protected function import(InputInterface $input, OutputInterface $output): int
    {
        $this->filePath = $input->getArgument(name: 'filePath');
        $this->delimiter = $input->getOption(name: 'delimiter');
        $proposalFormId = $input->getArgument(name: 'proposal-form');

        // @var ProposalForm $proposalForm
        $this->proposalForm = $this->proposalFormRepository->find(id: $proposalFormId);
        $this->questionsMap = [];
        $this->newUsersMap = [];

        if (null === $this->proposalForm) {
            $output->writeln(
                messages: '<error>Proposal Form with id '
                    . $proposalFormId
                    . ' was not found in your database. Please create it or change the id.</error>'
            );
            $output->writeln(messages: '<error>Import cancelled. No proposal was created.</error>');

            return 1;
        }

        $rows = $this->getRecords();
        $count = \count(value: iterator_to_array(iterator: $rows));

        if (0 === $count) {
            $output->writeln(
                messages: '<error>Your file with path '
                    . $this->filePath
                    . ' was not found or no proposal was found in your file. Please verify your path and file\'s content.</error>'
            );
            $output->writeln(messages: '<error>Import cancelled. No proposal was created.</error>');

            return 1;
        }

        $progress = new ProgressBar(output: $output, max: $count - 1);
        $progress->start();

        $loop = 1;

        /** @var Row $row */
        foreach ($rows as $row) {
            $row = $row->toArray();
            // if first line : check if headers are valid
            if (1 === $loop) {
                if (!$this->isValidHeaders(output: $output)) {
                    return $this->generateContentException(output: $output);
                }
            } else {
                if (!$this->isValidRow(row: $row, output: $output)) {
                    return $this->generateContentException(output: $output);
                }

                $proposal = new Proposal();

                $proposal->setTitle(title: Text::escapeHtml(str: $row[$this->headers['name']]));

                /** @var User $author */
                $author = $this->userRepository->findOneBy(criteria: [
                    'email' => $row[$this->headers['author']],
                ]);

                if (!$author) {
                    if (filter_var(value: $row[$this->headers['author']], filter: \FILTER_VALIDATE_EMAIL)) {
                        $output->writeln(
                            messages: '<error>Could not find user for "'
                                . $row[$this->headers['author']]
                                . '"</error>'
                        );

                        return 1;
                    }
                    if (!isset($this->newUsersMap[trim(string: (string) $row[$this->headers['author']])])) {
                        $output->writeln(
                            messages: '<info>Creating a new user with a fake email and username: '
                                . $row[$this->headers['author']]
                                . '</info>'
                        );
                        $this->newUsersMap[
                            trim(string: (string) $row[$this->headers['author']])
                        ] = $this->createUserFromUsername(username: trim(string: (string) $row[$this->headers['author']]));
                    }
                    $author = $this->newUsersMap[trim(string: (string) $row[$this->headers['author']])];
                }

                $district = $this->districtRepository->findDistrictByName(
                    name: trim(string: (string) $row[$this->headers['district_name']]),
                    form: $this->proposalForm
                );

                $status = $this->statusRepository->findOneBy(criteria: [
                    'name' => trim(string: (string) $row[$this->headers['collect_status']]),
                    'step' => $this->proposalForm->getStep(),
                ]);

                if (null === $author) {
                    return $this->generateContentException(output: $output);
                }

                $proposal->setAuthor(author: $author);
                $proposal->setProposalForm(proposalForm: $this->proposalForm);
                $proposal->setDistrict(district: $district);
                $proposal->setStatus(status: $status);
                if ('' !== $row[$this->headers['address']]) {
                    $proposal->setAddress(
                        address: $this->map->getFormattedAddress(address: $row[$this->headers['address']])
                    );
                }

                if ('' !== $row[$this->headers['estimation']]) {
                    $proposal->setEstimation(estimation: (float) $row[$this->headers['estimation']]);
                }

                if ('' !== $row[$this->headers['category']]) {
                    $proposalCategory = $this->proposalCategoryRepository->findOneBy(criteria: [
                        'name' => trim(string: (string) $row[$this->headers['category']]),
                        'form' => $this->proposalForm,
                    ]);
                    $proposal->setCategory(category: $proposalCategory);
                }

                if ('' !== $row[$this->headers['summary']]) {
                    $proposal->setSummary(summary: Text::escapeHtml(str: $row[$this->headers['summary']]));
                }

                $proposal->setBody(body: nl2br(string: (string) $row[$this->headers['body']]));

                if ($input->hasOption(name: 'illustrations')) {
                    try {
                        $filePath
                            = $input->getArgument(name: 'illustrations-path')
                            . \DIRECTORY_SEPARATOR
                            . $row[$this->headers['proposal_illustration']];
                        $info = pathinfo(path: $filePath);
                        if (!isset($info['extension'])) {
                            $filePath .= '.jpg';
                        }
                        if (
                            '' !== $row[$this->headers['proposal_illustration']]
                            && file_exists(filename: $filePath)
                        ) {
                            $thumbnail = $this->mediaManager->createImageFromPath(path: $filePath);
                            $proposal->setMedia(media: $thumbnail);
                        }
                    } catch (\Exception) {
                        $output->writeln(messages: '<info>' . $this->filePath . '</info> not found.');
                    }
                }

                if (\count(value: $this->customFields) > 0) {
                    foreach ($this->customFields as $questionTitle) {
                        $reponse = (new ValueResponse())
                            ->setQuestion(question: $this->questionsMap[$questionTitle])
                            ->setValue($row[$this->headers[$questionTitle]] ?? '')
                        ;
                        $proposal->addResponse(response: $reponse);
                    }
                }

                $this->om->persist($proposal);
            }

            ++$loop;
        }

        try {
            $this->om->flush();
        } catch (\Exception $e) {
            $output->writeln(
                messages: '<error>Error when flushing proposals : ' . $e->getMessage() . '</error>'
            );

            return 1;
        }

        $progress->finish();

        $output->writeln(
            messages: '<info>'
                . (\count(value: iterator_to_array(iterator: $rows)) - 1)
                . ' proposals successfully created.</info>'
        );

        return 0;
    }

    protected function createUserFromUsername(string $username): UserInterface
    {
        $user = new User();
        $user->setUsername(username: $username);
        $user->setEmail(
            email: filter_var(value: $username . '@fake-email-cap-collectif.com', filter: \FILTER_SANITIZE_EMAIL)
        );
        $user->setPlainPassword(plainPassword: 'ykWc+ud(4vza2|');
        $user->setEnabled(enabled: true);
        $this->om->persist($user);

        return $user;
    }

    protected function isValidRow(array $row, OutputInterface $output): bool
    {
        $hasError = false;
        if (\count(value: array_values(array: $row)) < \count(value: array_merge(self::HEADERS, $this->customFields))) {
            $hasError = true;
        }

        // name, author are mandatory
        if ('' === $row[$this->headers['name']] || '' === $row[$this->headers['author']]) {
            $hasError = true;
        }

        if ($hasError) {
            return (bool) $this->generateContentException(output: $output);
        }

        return true;
    }

    protected function isValidHeaders(OutputInterface $output): bool
    {
        if (\count(value: $this->customFields) > 0) {
            $found = false;
            foreach ($this->proposalForm->getRealQuestions() as $question) {
                if (\in_array(needle: $question->getTitle(), haystack: $this->customFields, strict: true)) {
                    $found = true;
                    $this->questionsMap[$question->getTitle()] = $question;
                }
            }
            if (!$found) {
                $output->writeln(messages: '<error>Error could not find all questions</error>');

                return false;
            }
        }

        return true;
    }

    /**
     * @throws UnsupportedTypeException
     * @throws ReaderNotOpenedException
     * @throws IOException
     */
    protected function getRecords(): \Iterator
    {
        /** @var Reader $reader */
        $reader = ReaderEntityFactory::createCSVReader();
        $reader->setFieldDelimiter(fieldDelimiter: $this->delimiter ?? ';');

        $reader->open(filePath: $this->filePath);

        /** @var Sheet $sheet */
        foreach ($reader->getSheetIterator() as $sheet) {
            /** @var RowIterator $rows */
            $rows = $sheet->getRowIterator();

            /** @var Row $row */
            foreach ($rows as $row) {
                $a = $row->toArray();
                $this->customFields = array_values(array: array_diff($a, $this::HEADERS));

                break;
            }
            $this->headers = array_flip(array: array_merge($this::HEADERS, $this->customFields));

            return $sheet->getRowIterator();
        }

        return new \ArrayIterator(array: []);
    }

    protected function generateContentException(OutputInterface $output): int
    {
        $output->writeln(messages: '<error>Content of your file is not valid.</error>');
        $output->writeln(messages: '<error>Import cancelled. No proposal was created.</error>');

        return 1;
    }
}
