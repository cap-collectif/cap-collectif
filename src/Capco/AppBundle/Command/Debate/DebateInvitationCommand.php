<?php

namespace Capco\AppBundle\Command\Debate;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateVoteToken;
use Capco\AppBundle\Notifier\DebateNotifier;
use Capco\AppBundle\Repository\Debate\DebateVoteTokenRepository;
use Capco\AppBundle\Repository\DebateRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Find id of a debate : SELECT debate.id, step.title FROM debate LEFT JOIN step ON step.id = step_id;.
 */
class DebateInvitationCommand extends Command
{
    final public const NAME = 'capco:debate:invite';
    final public const ARG_DEBATE = 'debate';
    final public const OPT_REMINDER = 'reminder';
    final public const OPT_TEST_TOKEN = 'test-token';
    final public const OPT_TEST_EMAIL = 'test-email';
    final public const OPT_BATCH = 'batch';
    final public const OPT_BATCH_DEFAULT = 10;
    final public const OPT_LIMIT = 'limit';

    public function __construct(
        ?string $name,
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly DebateRepository $debateRepository,
        private readonly DebateVoteTokenRepository $voteTokenRepository,
        private readonly DebateNotifier $debateNotifier
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: self::NAME)
            ->setDescription(description: 'Send an email to all confirmed users who has not voted in debate')
            ->addArgument(name: self::ARG_DEBATE, mode: InputArgument::REQUIRED, description: 'the id of the debate')
            ->addOption(
                name: self::OPT_REMINDER,
                shortcut: 'r',
                mode: InputOption::VALUE_NONE,
                description: 'the email shall be sent as a reminder'
            )
            ->addOption(
                name: self::OPT_BATCH,
                shortcut: 'b',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'the amount of email to launch between each save',
                default: self::OPT_BATCH_DEFAULT
            )
            ->addOption(
                name: self::OPT_LIMIT,
                shortcut: 'l',
                mode: InputOption::VALUE_OPTIONAL,
                description: 'the limit of emails to be sent',
                default: null
            )
            ->addOption(
                name: self::OPT_TEST_TOKEN,
                shortcut: null,
                mode: InputOption::VALUE_NONE,
                description: '/!\ Should be used for CI only /!\ .To generate non-randomized tokens.'
            )
            ->addOption(
                name: self::OPT_TEST_EMAIL,
                shortcut: null,
                mode: InputOption::VALUE_OPTIONAL,
                description: 'To send the email to a tester.'
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $debate = $this->getDebate(input: $input);
        $isReminder = $input->getOption(name: self::OPT_REMINDER);
        $limit = $input->getOption(name: self::OPT_LIMIT);
        $batch = $input->getOption(name: self::OPT_BATCH);
        $testEmail = $input->getOption(name: self::OPT_TEST_EMAIL);
        if ($batch < 1) {
            $batch = self::OPT_BATCH_DEFAULT;
        }
        $total = $testEmail
            ? 1
            : $this->userRepository->countConfirmedUsersWithoutVoteInDebate(debate: $debate);
        $usersLoaded = 0;
        $mailSent = 0;
        $progressBar = new ProgressBar(output: $output, max: $limit ?? $total);
        do {
            $users = $this->getUsers(debate: $debate, usersLoaded: $usersLoaded, testEmail: $testEmail);
            $usersLoaded += \count(value: $users);

            foreach ($users as $user) {
                try {
                    $voteToken = $this->getVoteToken(user: $user, debate: $debate);
                    if (
                        null === $voteToken
                        || ($isReminder && $voteToken->isValid())
                        || $testEmail
                    ) {
                        $this->sendInvitation(
                            user: $user,
                            debate: $debate,
                            token: $voteToken,
                            isReminder: $isReminder,
                            fixedToken: $input->getOption(name: self::OPT_TEST_TOKEN)
                        );
                        ++$mailSent;
                        if (0 === $mailSent % $batch) {
                            $this->em->flush();
                        }
                        if ($limit) {
                            if ($limit <= $mailSent) {
                                break;
                            }
                            $progressBar->advance();
                        }
                    }
                } catch (\Exception $exception) {
                    $output->writeln(
                        messages: '<error>DebateInvitationCommand error : '
                            . $user->getEmail()
                            . ' => '
                            . $exception->getMessage()
                            . '</error>'
                    );
                }
                if (null === $limit) {
                    $progressBar->advance();
                }
            }
        } while ($usersLoaded < $total && (null === $limit || $mailSent < $limit));
        $this->em->flush();
        $progressBar->finish();

        $output->writeln(messages: "\n{$mailSent} email(s) sent to invite to debate " . $debate->getId());

        return 0;
    }

    private function getUsers(Debate $debate, int $usersLoaded, ?string $testEmail): array
    {
        if ($testEmail) {
            $testUser = $this->userRepository->findOneByEmail(email: $testEmail);
            if ($testUser) {
                return [$testUser];
            }

            throw new \RuntimeException(message: $testEmail . ' not found');
        }

        return $this->userRepository->getConfirmedUsersWithoutVoteInDebate(debate: $debate, firstResult: $usersLoaded);
    }

    private function sendInvitation(
        User $user,
        Debate $debate,
        ?DebateVoteToken $token,
        bool $isReminder,
        bool $fixedToken = false
    ): void {
        if (null === $token) {
            $token = $this->createVoteToken(user: $user, debate: $debate, fixedToken: $fixedToken);
        }

        $this->debateNotifier->sendDebateInvitation(voteToken: $token, isReminder: $isReminder);
    }

    private function createVoteToken(
        User $user,
        Debate $debate,
        bool $fixedToken = false
    ): DebateVoteToken {
        $testToken = $fixedToken ? $debate->getId() . '-' . $user->getId() : null;

        $token = new DebateVoteToken(user: $user, debate: $debate, token: $testToken);
        $this->em->persist($token);

        return $token;
    }

    private function getVoteToken(User $user, Debate $debate): ?DebateVoteToken
    {
        return $this->voteTokenRepository->getUserDebateToken(user: $user, debate: $debate);
    }

    private function getDebate(InputInterface $input): Debate
    {
        $debateId = $input->getArgument(name: self::ARG_DEBATE);
        $debate = $this->debateRepository->find(id: $debateId);
        if (null === $debate) {
            throw new \RuntimeException(message: "debate {$debateId} not found");
        }

        return $debate;
    }
}
