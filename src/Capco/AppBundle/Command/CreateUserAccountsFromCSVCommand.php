<?php

namespace Capco\AppBundle\Command;

use Box\Spout\Common\Entity\Row;
use Box\Spout\Common\Exception\SpoutException;
use Box\Spout\Common\Type;
use Box\Spout\Writer\Common\Creator\WriterEntityFactory;
use Box\Spout\Writer\CSV\Writer;
use Box\Spout\Writer\WriterInterface;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Helper\ConvertCsvToArray;
use Capco\AppBundle\Notifier\UserNotifier;
use Capco\AppBundle\Repository\RegistrationFormRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Cocur\Slugify\Slugify;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\TokenGenerator\TokenGeneratorInterface;

class CreateUserAccountsFromCSVCommand extends Command
{
    protected const HEADERS_WITH_FORGOT_PASSWORD_LINK = ['email', 'confirmation_link'];
    protected const HEADERS_WITH_PASSWORD = ['first_name', 'last_name', 'email', 'password'];

    public function __construct(
        protected UserRepository $userRepository,
        protected EntityManagerInterface $entityManager,
        protected TokenGeneratorInterface $tokenGenerator,
        protected RouterInterface $router,
        protected ConvertCsvToArray $csvReader,
        protected RegistrationFormRepository $registrationFormRepository,
        protected UserNotifier $userNotifier
    ) {
        parent::__construct();
    }

    protected function configure()
    {
        $this->setName(name: 'capco:create-users-account-from-csv')
            ->addArgument(
                name: 'input',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the file you want to use.'
            )
            ->addArgument(
                name: 'output',
                mode: InputArgument::REQUIRED,
                description: 'Please provide the path of the export.'
            )
            ->addOption(
                name: 'with-custom-fields',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to import custom fields for an user.'
            )
            ->addOption(
                name: 'with-password',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to generate a CSV with users password.'
            )
            ->addOption(
                name: 'force-enabled',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to force enable imported users.'
            )
            ->addOption(
                name: 'force-confirmed-email',
                shortcut: false,
                mode: InputOption::VALUE_NONE,
                description: 'set this option to consider confirmed email for imported users.'
            )
            ->addOption(
                name: 'generate-email',
                shortcut: false,
                mode: InputOption::VALUE_OPTIONAL,
                description: 'set this option to generate email for imported users.'
            )
            ->addOption(
                name: 'delimiter',
                shortcut: 'd',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'Delimiter used in csv',
                default: ';'
            )
            ->addUsage(usage: '--with-password --delimiter="," --force-enabled --force-confirmed-email /path/to/accounts-to-create.csv /path/to/created-accounts.csv')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $io = new SymfonyStyle(input: $input, output: $output);
        $sendEmail = false; // Not used for now
        $inputFilePath = $input->getArgument(name: 'input');
        $outputFilePath = $input->getArgument(name: 'output');
        $delimiter = $input->getOption(name: 'delimiter');
        $withPassword = $input->getOption(name: 'with-password');
        $forceEnabled = $input->getOption(name: 'force-enabled');
        $forceConfirmedEmail = $input->getOption(name: 'force-confirmed-email');
        $withQuestions = $input->getOption(name: 'with-custom-fields');
        $generateEmail = $input->getOption(name: 'generate-email');

        if (!is_file(filename: $inputFilePath)) {
            $io->error(message: 'File "' . $inputFilePath . '" does not exist.');

            return Command::FAILURE;
        }
        if (!str_ends_with(haystack: (string) $inputFilePath, needle: '.csv')) {
            $io->error(message: 'Only csv files are allowed');

            return Command::FAILURE;
        }

        $rows = $this->csvReader->convert(filename: $inputFilePath, delimiter: $delimiter);

        // We ask for a domain when this option is passed without a value.
        if (true === $generateEmail) {
            $emailDomain = $io->ask(
                question: 'What is the email\'s domain do you want to use? (e.g: cap-collectif.com)'
            );
        } else {
            $emailDomain = $generateEmail;
        }

        $createdCount = 0;
        $outputHeadersRow = $withPassword
            ? self::HEADERS_WITH_PASSWORD
            : self::HEADERS_WITH_FORGOT_PASSWORD_LINK;

        try {
            /** @var Writer $writer */
            $writer = WriterFactory::create(writerType: Type::CSV, delimiter: $delimiter);
            $writer->setShouldAddBOM(shouldAddBOM: false);
            $writer->openToFile(outputFilePath: $outputFilePath);
            $writer->addRow(row: WriterEntityFactory::createRowFromArray(cellValues: $outputHeadersRow));
        } catch (SpoutException $spoutException) {
            throw new \RuntimeException(message: __METHOD__ . $spoutException->getMessage());
        }

        // We deduplicate rows by email
        $deduplicatedRows = !$generateEmail ? $this->deduplicateEmail(rows: $rows, output: $io) : $rows;

        $progressBar = new ProgressBar(output: $output, max: \count(value: $deduplicatedRows));
        $progressBar->start();

        foreach ($deduplicatedRows as $row) {
            $progressBar->advance();
            $email = filter_var(
                value: !$generateEmail ? $row['email'] : $this->generateEmail(row: $row, domain: $emailDomain),
                filter: \FILTER_SANITIZE_EMAIL
            );

            try {
                $previousUser = $this->userRepository->findOneByEmail(email: $email);
                if ($previousUser) {
                    $io->warning(message: 'Skipping existing user: ' . $email);

                    continue;
                }

                /** @var User $user */
                $user = new User();
                $user->setEmail(email: $email);

                $generatedPassword = $row['password'] ?? bin2hex(string: random_bytes(length: 4));

                if (!$generateEmail && !$forceConfirmedEmail) {
                    $user->setUsername(username: $row['username']);
                    $user->setConfirmationToken(confirmationToken: $this->tokenGenerator->generateToken());
                    $user->setResetPasswordToken(token: $this->tokenGenerator->generateToken());
                } else {
                    $user->setUsername(username: $row['first_name'] . ' ' . $row['last_name']);
                    $user->setFirstname(firstname: $row['first_name']);
                    $user->setLastname(lastname: $row['last_name']);
                    $user->setPlainPassword(plainPassword: $generatedPassword);
                }

                $user->setEnabled(enabled: $generateEmail || $forceEnabled);

                // Handle custom questions
                if ($withQuestions) {
                    $registrationForm = $this->registrationFormRepository->findCurrent();
                    $questions = $registrationForm->getRealQuestions();

                    if ($questions->count() > 0) {
                        foreach ($questions as $question) {
                            if (isset($row[$question->getTitle()])) {
                                $value = $row[$question->getTitle()];
                                $response = new ValueResponse();
                                $response->setValue(value: $value);
                                $response->setQuestion(question: $question);
                                $user->addResponse(response: $response);
                            }
                        }
                    }
                }

                $this->entityManager->persist($user);
                $this->entityManager->flush();

                if (!$generateEmail && !$forceConfirmedEmail) {
                    $confirmationUrl = $this->router->generate(
                        name: 'account_confirm_email',
                        parameters: [
                            'token' => $user->getConfirmationToken(),
                        ],
                        referenceType: true
                    );
                    if ($sendEmail) {
                        $this->userNotifier->emailConfirmation(user: $user);
                    }
                    $writer->addRow(
                        row: WriterEntityFactory::createRowFromArray(cellValues: [
                            $user->getEmail(),
                            $confirmationUrl,
                        ])
                    );
                } else {
                    $writer->addRow(
                        row: WriterEntityFactory::createRowFromArray(cellValues: [
                            $user->getFirstname(),
                            $user->getLastname(),
                            $user->getEmail(),
                            $generatedPassword,
                        ])
                    );
                }
                ++$createdCount;
            } catch (\Exception $e) {
                $io->error(message: $e->getMessage());
                $io->error(message: 'Failed to create user : ' . $email);
            }
        }
        if ($writer instanceof WriterInterface) {
            $writer->close();
        }
        $progressBar->finish();
        $io->success(message: $createdCount . ' users created.');

        return Command::SUCCESS;
    }

    private function deduplicateEmail(array $rows, SymfonyStyle $output): array
    {
        $deduplicatedRows = [];

        foreach ($rows as $row) {
            if ($row instanceof Row) {
                $row = $row->toArray();
            }
            $niddle = $row['email'];
            if (isset($deduplicatedRows[$niddle])) {
                continue;
            }
            $deduplicatedRows[$niddle] = $row;
        }
        if (\count(value: $rows) > \count(value: $deduplicatedRows)) {
            $output->warning(
                message: 'Skipping ' . (\count(value: $rows) - \count(value: $deduplicatedRows)) . ' duplicated email(s).'
            );
        }

        return $deduplicatedRows;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function generateEmail(array $row, string $domain): string
    {
        return sprintf(
            '%s@%s',
            Slugify::create()->slugify(string: $row['first_name'] . '-' . $row['last_name']),
            $domain
        );
    }
}
