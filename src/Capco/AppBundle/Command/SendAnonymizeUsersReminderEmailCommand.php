<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Message\AnonymizationReminderMessage;
use Capco\AppBundle\Repository\ParticipantRepository;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(name: 'capco:send_anonymize_users_reminder_email_command', description: 'Send anonymize reminder email to users that has been inactive since X days')]
class SendAnonymizeUsersReminderEmailCommand extends Command
{
    private const DEFAULT_BATCH_SIZE = 1000;

    public function __construct(
        private readonly int $anonymizationInactivityDays,
        private readonly UserRepository $userRepository,
        private readonly ParticipantRepository $participantRepository,
        private readonly Manager $manager,
        private readonly LoggerInterface $logger,
        private readonly MessageBusInterface $bus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'batchSize',
            null,
            InputOption::VALUE_REQUIRED,
            'The limit of users to fetch by batch.',
            self::DEFAULT_BATCH_SIZE
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->manager->isActive(Manager::user_anonymization_automated)) {
            $this->logger->warning(Manager::user_anonymization_automated . ' feature must be enabled');
            (new SymfonyStyle($input, $output))->warning(Manager::user_anonymization_automated . ' feature must be enabled');

            return Command::SUCCESS;
        }

        $batchSize = (int) $input->getOption('batchSize');
        if ($batchSize < 1) {
            (new SymfonyStyle($input, $output))->error('The batch size must be positive.');

            return Command::FAILURE;
        }

        $inactivityLimitDate = (new \DateTimeImmutable())->modify('-' . $this->anonymizationInactivityDays . ' days');
        $afterUserId = null;
        $afterParticipantId = null;
        do {
            $users = $this->userRepository->findInactiveUsersEmailAndAnonToken($inactivityLimitDate, $batchSize, $afterUserId, idsOnly: true);
            $participants = $this->participantRepository->findInactiveParticipantsEmailAndAnonToken($inactivityLimitDate, $batchSize, $afterParticipantId, idsOnly: true);
            $userIds = array_column($users, 'id');
            $participantIds = array_column($participants, 'id');
            if ([] !== $userIds) {
                $this->bus->dispatch(new AnonymizationReminderMessage($userIds, []));
                $afterUserId = end($userIds);
            }
            if ([] !== $participantIds) {
                $this->bus->dispatch(new AnonymizationReminderMessage([], $participantIds));
                $afterParticipantId = end($participantIds);
            }
        } while ([] !== $userIds || [] !== $participantIds);

        $output->writeln('Scheduled anonymization reminders processing.');

        return Command::SUCCESS;
    }
}
