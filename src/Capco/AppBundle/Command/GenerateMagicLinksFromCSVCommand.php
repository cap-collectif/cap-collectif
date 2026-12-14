<?php

declare(strict_types=1);

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Enum\UserRole;
use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\UserBundle\Authenticator\Dto\MagicLinkPayload;
use Capco\UserBundle\Authenticator\MagicLinkAuthenticator;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Core\User\UserEmailProvider;
use Doctrine\ORM\EntityManagerInterface;
use Firebase\JWT\JWT;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class GenerateMagicLinksFromCSVCommand extends Command
{
    private const FILE_FOLDER = '/var/magiclinks/';
    private SymfonyStyle $style;
    private string $absoluteFilePath;

    private array $users = [];
    private array $newUsers = [];
    private array $generatedUsernames = [];
    private int $newMagicLinksCount = 0;
    private array $unHandledUsers = [];

    public function __construct(
        private readonly UserEmailProvider $userProvider,
        private readonly EntityManagerInterface $em,
        private readonly KernelInterface $kernel,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordEncoderInterface $passwordEncoder,
        private readonly ConfigFileSystem $filesystem,
        private readonly RouterInterface $router
    ) {
        parent::__construct();
    }

    public function execute(InputInterface $input, OutputInterface $output)
    {
        $this->style = new SymfonyStyle(input: $input, output: $output);
        $this->style->newLine();
        $this->style->title(message: 'Generate magic links from CSV file');

        $filePath = $input->getArgument(name: 'filePath');
        $this->absoluteFilePath = $this->kernel->getProjectDir() . '/' . $filePath;
        if (!file_exists(filename: $this->absoluteFilePath)) {
            $this->style->error(message: sprintf('File not found: %s', $this->absoluteFilePath));

            exit;
        }
        if (!str_ends_with(haystack: (string) $filePath, needle: '.csv')) {
            $this->style->error(message: 'Only csv files are allowed');

            exit;
        }

        $file = $this->readFile(filePath: $filePath);
        $this->style->definitionList(
            ['File path' => $input->getArgument(name: 'filePath')],
            ['Number of users to create' => $this->getNewUsersCount(file: $file)]
        );

        if ([] !== $this->newUsers) {
            $confirm = $this->style->confirm(question: 'Do you wish to continue?');
            $this->style->caution(message: 'This may take a while due to password encoding.');
            if (!$confirm) {
                $this->style->warning(message: 'Command aborted');

                return Command::FAILURE;
            }

            try {
                $this->createNewUsers();
            } catch (\Throwable $th) {
                $this->style->error(message: $th->getMessage());

                return Command::FAILURE;
            }
        } else {
            $this->style->warning(message: 'No new users to create, skipping.');
        }

        $this->style->definitionList(
            ['Number of magic links to create' => $this->getNewMagicLinksCount()]
        );

        $confirm = $this->style->confirm(question: 'Do you wish to continue?');
        if (!$confirm) {
            $this->style->warning(message: 'Command aborted');

            return Command::FAILURE;
        }

        try {
            $newData = $this->createNewMagicLinks();
            $baseFileName = basename(path: $this->absoluteFilePath, suffix: '.csv');
            $this->insertDataIntoFile(baseFileName: $baseFileName, newData: $newData);
        } catch (\Throwable $th) {
            $this->style->error(message: $th->getMessage());
            $this->style->error(message: $th->getTraceAsString());

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    protected function configure()
    {
        $this
            ->setName(name: 'capco:generate:magiclinks')
            ->setDescription(description: 'Generate magic links from CSV file')
            ->setHelp(help: 'This command allows you to generate magic links from CSV file')
            ->addArgument(name: 'filePath', mode: InputArgument::REQUIRED, description: 'Please provide the path of the file you want to use.')
        ;
    }

    private function readFile(string $filePath): \SplFileObject
    {
        $file = new \SplFileObject(filename: $this->absoluteFilePath);
        $file->setFlags(flags: \SplFileObject::READ_CSV);
        $file->setCsvControl(separator: ',');

        $this->style->section(message: 'Reading file');

        return $file;
    }

    private function getNewUsersCount(\SplFileObject $file): int
    {
        $header = false;
        $count = 0;
        foreach ($file as $row) {
            if (false === $header) {
                $header = true;

                continue;
            }
            if (empty(trim(string: $row[0] ?? ''))) {
                continue;
            }

            if (null === $this->userProvider->findUser(email: $row[0])) {
                ++$count;
                $this->newUsers[] = $row;
            }
        }

        return $count;
    }

    private function getNewMagicLinksCount(): int
    {
        $this->users = $this->userRepository->findAllNonAdmin();
        $this->newMagicLinksCount = \count(value: $this->users);

        return $this->newMagicLinksCount;
    }

    private function createNewUsers(): void
    {
        $this->style->section(message: 'Creating new users');
        $this->style->progressStart(max: \count(value: $this->newUsers));
        $passwords = [];
        $count = 0;
        foreach ($this->newUsers as $row) {
            $password = $this->generateUniquePassword(passwords: $passwords);
            $user = new User();

            $username = trim(string: ($row[1] ?? '') . ' ' . ($row[2] ?? ''));

            $user
                ->setEmail(email: $row[0])
                ->setFirstname(firstname: $row[1] ?? null)
                ->setLastname(lastname: $row[2] ?? null)
                ->setUsername(username: empty($username) ? $this->generateUniqueUsername() : $username)
                ->setPassword(password: $this->passwordEncoder->encodePassword(user: $user, plainPassword: $password))
                ->setEnabled(enabled: true)
                ->addRole(role: UserRole::ROLE_USER)
            ;

            $this->em->persist($user);
            ++$count;
            if (0 === $count % 10) {
                $this->em->flush();
                $this->em->clear();
            }
            $this->style->progressAdvance(step: 1);
        }

        $this->em->flush();
        $this->em->clear();
        $this->style->progressFinish();
        $this->style->definitionList(
            ['New usernames' => implode(separator: ',', array: $this->generatedUsernames)]
        );
    }

    private function generateUniquePassword(array &$passwords, int $maxRetries = 100): string
    {
        if (\in_array(needle: $password = bin2hex(string: openssl_random_pseudo_bytes(length: 4)), haystack: $passwords)) {
            return $this->generateUniquePassword(passwords: $passwords, maxRetries: --$maxRetries);
        }

        $passwords[] = $password;

        if ($maxRetries < 0) {
            throw new \Exception(message: 'Could not generate unique password');
        }

        return $password;
    }

    private function generateUniqueUsername(int $maxRetries = 100): string
    {
        $userName = str_split(string: 'YXXXYYXX');
        foreach ($userName as &$letter) {
            if ('Y' === $letter) {
                $letter = $this->getRandomLetter();

                continue;
            }

            if ('X' === $letter) {
                $letter = (string) $this->getRandomNumber();
            }
        }

        $userName = implode(separator: '', array: $userName);

        if (
            !\in_array(needle: $userName, haystack: $this->generatedUsernames)
            && !$this->userRepository->findBy(criteria: ['username' => $userName])
        ) {
            $this->generatedUsernames[] = $userName;

            return $userName;
        }

        if ($maxRetries > 0) {
            return $this->generateUniqueUsername(maxRetries: $maxRetries--);
        }

        throw new \Exception(message: 'Could not generate a unique username');
    }

    /**
     * Generates a random letter between A and Z.
     */
    private function getRandomLetter(): string
    {
        return \chr(codepoint: random_int(min: 65, max: 90));
    }

    private function getRandomNumber(): int
    {
        return random_int(min: 0, max: 9);
    }

    private function createNewMagicLinks(): array
    {
        $this->style->section(message: 'Creating new magic links');
        $this->style->progressStart(max: $this->newMagicLinksCount);

        $homePageRedirect = $this->router->generate(name: 'app_homepage', parameters: [], referenceType: UrlGeneratorInterface::ABSOLUTE_URL);

        $privateKey = $this->filesystem->get(key: 'jwt/private.pem')->getContent();

        $count = 0;
        $newData = [];

        foreach ($this->users as $key2 => $user2) {
            $newData[$key2] = [
                'email' => $user2->getEmail(),
                'username' => $user2->getUsername(),
                'magic_link' => '',
                'magic_link_creation' => (new \DateTime())->format(format: 'Y-m-d'),
            ];
        }

        foreach ($newData as $key => $user) {
            try {
                $payload = (new MagicLinkPayload(email: $user['email'], username: $user['username'], redirect: $homePageRedirect))->toArray();
                $token = JWT::encode(payload: $payload, key: $privateKey, alg: MagicLinkAuthenticator::JWT_ENCRYPTION_ALGORITHM);
                $user['magic_link'] = $this->router
                    ->generate(name: 'capco_magic_link', parameters: ['token' => $token], referenceType: UrlGeneratorInterface::ABSOLUTE_URL)
                ;
                $newData[$user['email']] = $user;
                ++$count;
            } catch (\Throwable) {
                $this->unHandledUsers[] = $user;
            }
            unset($newData[$key]);
            $this->style->progressAdvance();
        }

        $this->style->progressFinish();
        $this->style->success(message: $count . ' magic links generated !');

        return $newData;
    }

    private function insertDataIntoFile(string $baseFileName, array $newData): void
    {
        $this->style->section(message: 'Inserting data into file');
        $this->style->progressStart(max: \count(value: $newData));

        $count = 0;
        $input = fopen(filename: $this->absoluteFilePath, mode: 'r+');
        $output = fopen(filename: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '.tmp', mode: 'w+');
        $errorLogs = fopen(filename: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_errors.csv', mode: 'w+');

        $headers = false;
        while (false !== ($row = fgetcsv(stream: $input))) {
            try {
                if (false === $headers) {
                    $headers = true;
                    $headersList = [
                        'email',
                        'username',
                        'magic_link_creation',
                        'magic_link',
                    ];
                    fputcsv(stream: $output, fields: $headersList);
                    fputcsv(stream: $errorLogs, fields: $headersList);

                    continue;
                }

                $email = $row[0];
                if (\array_key_exists(key: $email, array: $newData)) {
                    fputcsv(stream: $output, fields: [
                        $newData[$email]['email'],
                        $newData[$email]['username'],
                        $newData[$email]['magic_link_creation'],
                        $newData[$email]['magic_link'],
                    ]);
                    ++$count;
                    $this->style->progressAdvance();
                    unset($newData[$email]);
                } else {
                    $this->unHandledUsers[] = $row;
                }
            } catch (\Throwable) {
                $this->unHandledUsers[] = $row;
            }
        }

        foreach ($this->unHandledUsers as $user) {
            fputcsv(stream: $errorLogs, fields: $user);
        }

        foreach ($newData as $user) {
            fputcsv(stream: $output, fields: [
                $user['email'],
                $user['username'],
                $user['magic_link_creation'],
                $user['magic_link'],
            ]);
            ++$count;
            $this->style->progressAdvance();
        }

        fclose(stream: $input);
        fclose(stream: $output);

        if (1 === \count(value: file(filename: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_errors.csv'))) {
            unlink(filename: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_errors.csv');
        }

        rename(
            from: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '.tmp',
            to: $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_complete.csv'
        );

        $this->style->progressFinish();
        $unHandledUsersCount = \count(value: $this->unHandledUsers);
        if (0 < $unHandledUsersCount) {
            $this->style->warning(message: $unHandledUsersCount . ' users could not be handled. See '
                . $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_errors.csv for more details.');
        }
        $this->style->success(message: 'New completed file available at : ' . $this->kernel->getProjectDir() . self::FILE_FOLDER . $baseFileName . '_complete.csv');
        $durationInDays = $this->kernel->getContainer()->getParameter(name: 'magiclinks_duration_in_minutes') / 1440;
        $this->style->note(message: [
            'You can now send the file to the client after checking it.',
            'The links will be valid for ' . $durationInDays . ' days. (Determined by env var SYMFONY_MAGICLINKS_DURATION_IN_MINUTES during generation)',
            'The links will redirect to ' . $this->kernel->getContainer()->get(id: 'router')->generate('app_homepage', [], UrlGeneratorInterface::ABSOLUTE_URL),
        ]);
    }
}
