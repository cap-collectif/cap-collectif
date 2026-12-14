<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Helper\ConvertCsvToArray;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CreateUsersFromCsvCommand extends AbstractImportCsvCommand
{
    public const HEADER_USERNAME = 'username';
    public const HEADER_EMAIL = 'email';
    public const HEADER_PASSWORD = 'password';
    protected array $createdEmails = [];
    protected array $createdUsernames = [];

    public function __construct(
        ?string $name,
        protected UserRepository $userRepository,
        protected EntityManagerInterface $entityManager,
        ConvertCsvToArray $csvReader
    ) {
        parent::__construct(name: $name, csvReader: $csvReader);
    }

    protected function configure()
    {
        parent::configure();
        $this->setDescription(description: 'Import users from a CSV file');
    }

    protected function getRowErrors(array &$row): array
    {
        $errors = [];
        $this->checkEmail(errors: $errors, email: $row[self::HEADER_EMAIL]);
        if (empty($row[self::HEADER_PASSWORD])) {
            $errors[] = 'missing password';
        }

        return $errors;
    }

    protected function importRow(array $row): void
    {
        $user = $this->generateUser(username: $row[self::HEADER_USERNAME], email: $row[self::HEADER_EMAIL]);
        $user->setPlainpassword(plainPassword: $row[self::HEADER_PASSWORD]);

        if (!$this->dryRun) {
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
    }

    protected function handleRuntimeException(
        \RuntimeException $exception,
        OutputInterface $output
    ): int {
        if (self::ERROR_NO_FILE === $exception->getMessage()) {
            $output->writeln(messages: "<error>File {$this->filePath} not found !</error>");
        } elseif (self::ERROR_EMPTY_FILE === $exception->getMessage()) {
            $output->writeln(messages: '<error>No user found in file ! Maybe wrong delimiter ?</error>');
        } else {
            throw $exception;
        }

        return 1;
    }

    protected function successMessage(int $successCount, OutputInterface $output): int
    {
        $output->writeln(messages: "<info>{$successCount} users successfully created.</info>");

        return 0;
    }

    protected function generateUser(string $username, string $email): User
    {
        $user = new User();
        $user->setUsername(username: $username);
        $user->setEmail(email: filter_var(value: $email, filter: \FILTER_SANITIZE_EMAIL));
        $user->setEnabled(enabled: true);

        $this->createdEmails[] = $user->getEmail();
        $this->createdUsernames[] = $user->getUsername();

        return $user;
    }

    protected function checkEmail(array &$errors, $email): void
    {
        if (empty($email)) {
            $errors[] = 'missing email';
        } elseif ($this->isEmailAlreadyUsed(email: $email)) {
            $errors[] = "email {$email} is already used";
        }
    }

    private function isEmailAlreadyUsed(string $email): bool
    {
        if (\array_key_exists(key: $email, array: $this->createdEmails)) {
            return true;
        }
        if ($this->userRepository->findOneByCanonicalEmail(email: $email)) {
            return true;
        }

        return false;
    }
}
