<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\AbstractVote;
use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Model\Publishable;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\ProposalSelectionVoteRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class RemindUserAccountConfirmationBeforeStepCloseCommand extends Command
{
    public function __construct(
        private readonly AbstractStepRepository $stepRepository,
        private readonly UserRepository $userRepository,
        private readonly ProposalSelectionVoteRepository $proposalSelectionVoteRepository,
        private readonly RouterInterface $router,
        private readonly Publisher $publisher,
        ?string $name = null
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:remind-user-account-confirmation-before-step-close')
            ->setDescription(description: 'Remind users by email to confirm their account before step close')
            ->addOption(name: 'date', shortcut: null, mode: InputOption::VALUE_OPTIONAL)
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(messages: 'Reminding users to confirm their email before steps ending :');

        $steps = $this->getSteps(output: $output, input: $input);
        $users = $this->getUsersToConfirm(steps: $steps, output: $output);
        $this->addAnonymousArguments(steps: $steps, users: $users);

        $this->sendMessages(users: $users, output: $output);
        $output->writeln(messages: \count(value: $users) . ' reminders sent !');

        return 0;
    }

    private function sendMessages(array $users, OutputInterface $output): void
    {
        foreach ($users as $user) {
            $message = new Message(body: json_encode(value: $user));
            $this->publisher->publish(messageType: CapcoAppBundleMessagesTypes::USER_STEP_REMINDER, message: $message);
            $output->writeln(messages: 'send reminder to ' . $user['email']);
        }
    }

    private function addAnonymousArguments(array $steps, array &$users): void
    {
        foreach ($steps as $step) {
            if ($step instanceof DebateStep) {
                foreach ($step->getDebate()->getAnonymousArguments() as $argument) {
                    if (
                        !$argument->isPublished()
                        && !\array_key_exists(key: $argument->getEmail(), array: $users)
                    ) {
                        $users[$argument->getEmail()] = [
                            'username' => $argument->getUsername() ?? '',
                            'email' => $argument->getEmail(),
                            'confirmationUrl' => $this->router->generate(
                                name: 'capco_app_debate_publish_argument',
                                parameters: [
                                    'token' => $argument->getToken(),
                                    'stepId' => $step->getId(),
                                ],
                                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                            ),
                            'projectTitle' => $step->getProject()->getTitle(),
                        ];
                    }
                }
            }
        }
    }

    private function getSteps(OutputInterface $output, InputInterface $input): array
    {
        $date = self::getDate(input: $input);
        $steps = $this->stepRepository->getStepEndingBetween(
            before: self::getBeforeDate(date: $date),
            after: self::getAfterDate(date: $date)
        );
        foreach ($steps as $step) {
            $output->writeln(
                messages: $step->getTitle() . ' will end at ' . $step->getEndAt()->format('Y-m-d H:i:s')
            );
        }
        if (empty($steps)) {
            $output->writeln(messages: 'No step ending between 49 and 48h.');
        }

        return $steps;
    }

    private function getUsersToConfirm(array $steps, OutputInterface $output): array
    {
        if (empty($steps)) {
            return [];
        }

        $users = $this->getUnconfirmedUsers(output: $output);
        if (empty($users)) {
            return [];
        }

        $usersToConfirm = self::filterUsersWithUnpublishedContributions(users: $users, steps: $steps);
        $output->writeln(messages: \count(value: $usersToConfirm) . ' have unpublished contribution in ending step');

        return $usersToConfirm;
    }

    private function getUnconfirmedUsers(OutputInterface $output): array
    {
        $users = $this->userRepository->getUnconfirmedUsers();
        $output->writeln(messages: \count(value: $users) . ' unconfirmed users');

        return $users;
    }

    private function filterUsersWithUnpublishedContributions(array $users, array $steps): array
    {
        $filteredUsers = [];
        $filteredOut = [];
        foreach ($users as $user) {
            if (
                \array_key_exists(key: $user->getUsername(), array: $filteredUsers)
                || \array_key_exists(key: $user->getUsername(), array: $filteredOut)
            ) {
                break;
            }
            if ($step = $this->hasUserUnpublishedContributionsInAnyStep(user: $user, steps: $steps)) {
                $filteredUsers[$user->getEmail()] = [
                    'username' => $user->getUsername() ?? '',
                    'email' => $user->getEmail(),
                    'confirmationUrl' => $this->router->generate(
                        name: 'account_confirm_email_step',
                        parameters: [
                            'token' => $user->getConfirmationToken(),
                            'stepId' => $step->getId(),
                        ],
                        referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                    ),
                    'projectTitle' => $step->getProject()->getTitle(),
                ];
            } else {
                $filteredOut[$user->getEmail()] = $user->getEmail();
            }
        }

        return $filteredUsers;
    }

    private function hasUserUnpublishedContributionsInAnyStep(
        User $user,
        iterable $steps
    ): ?AbstractStep {
        foreach ($steps as $step) {
            if ($step->isParticipative()) {
                foreach ($user->getContributions() as $contribution) {
                    if (
                        $contribution instanceof Publishable
                        && !$contribution->isPublished()
                        && $contribution->getStep() === $step
                        && !$this->isVoteMissingMinimalNumber(contribution: $contribution, step: $step, user: $user)
                    ) {
                        return $step;
                    }
                }
            }
        }

        return null;
    }

    private function isVoteMissingMinimalNumber(
        Publishable $contribution,
        AbstractStep $step,
        User $user
    ): bool {
        return $contribution instanceof AbstractVote
            && $step instanceof SelectionStep
            && $step->getVotesMin()
            && $this->proposalSelectionVoteRepository->getByAuthorAndStep(author: $user, step: $step)
                < $step->getVotesMin();
    }

    private static function getDate(InputInterface $input): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable(datetime: $input->getOption(name: 'date'));
        } catch (\Exception) {
            throw new \RuntimeException(message: 'invalid date : ' . $input->getOption(name: 'date'));
        }
    }

    private static function getBeforeDate(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify(modifier: '+48 hours');
    }

    private static function getAfterDate(\DateTimeImmutable $date): \DateTimeImmutable
    {
        return $date->modify(modifier: '+49 hours');
    }
}
