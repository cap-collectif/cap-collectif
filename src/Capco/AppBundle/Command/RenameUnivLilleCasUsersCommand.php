<?php

declare(strict_types=1);

namespace Capco\AppBundle\Command;

use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\Core\User\SsoUsernameGenerator;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'capco:univ-lille:rename-cas-users', description: 'Replace Univ-Lille usernames that still match the CAS login.')]
final class RenameUnivLilleCasUsersCommand extends Command
{
    private const BATCH_SIZE = 100;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SsoUsernameGenerator $usernameGenerator,
        private readonly string $instanceName
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(name: 'apply', shortcut: null, mode: InputOption::VALUE_NONE, description: 'Save new usernames and profile slugs. By default, only count eligible accounts.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ('univ-lille' !== $this->instanceName) {
            $output->writeln(messages: '<error>This command is restricted to the univ-lille instance.</error>');

            return self::FAILURE;
        }

        $connection = $this->entityManager->getConnection();
        $ids = $connection->fetchFirstColumn(query: <<<'SQL'
            SELECT id FROM fos_user
            WHERE cas_id IS NOT NULL AND cas_id <> ''
              AND CAST(username AS BINARY) = CAST(cas_id AS BINARY)
              AND deleted_account_at IS NULL AND anonymized_at IS NULL
            ORDER BY id
            SQL);
        if (!$input->getOption(name: 'apply')) {
            $output->writeln(messages: 'Eligible accounts: ' . \count(value: $ids));

            return self::SUCCESS;
        }

        $renamed = 0;
        foreach (array_chunk(array: $ids, length: self::BATCH_SIZE) as $batch) {
            $renamed += $connection->transactional(func: fn (): int => $this->renameBatch(ids: $batch));
            $this->entityManager->clear();
        }
        $output->writeln(messages: "Renamed accounts: {$renamed}");

        return self::SUCCESS;
    }

    /** @param list<string> $ids */
    private function renameBatch(array $ids): int
    {
        // Recheck under lock to preserve profile edits made after selecting the IDs.
        $users = $this->entityManager->createQuery(dql: 'SELECT u FROM ' . User::class . ' u WHERE u.id IN (:ids)')
            ->setParameter(key: 'ids', value: $ids)
            ->setLockMode(lockMode: LockMode::PESSIMISTIC_WRITE)
            ->setHint(name: Query::HINT_REFRESH, value: true)
            ->getResult()
        ;

        $renamed = 0;
        foreach ($users as $user) {
            if (!$this->isEligibleForRename(user: $user)) {
                continue;
            }

            do {
                $username = $this->usernameGenerator->random();
            } while ($username === $user->getCasId());
            $user->setUsername(username: $username);
            ++$renamed;
        }
        $this->entityManager->flush();

        return $renamed;
    }

    private function isEligibleForRename(User $user): bool
    {
        $login = $user->getCasId();

        return null !== $login && '' !== $login && $user->getUsername() === $login && !$user->isAnonymized();
    }
}
