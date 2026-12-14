<?php

namespace Capco\AppBundle\Command;

use Capco\AppBundle\Following\ActivitiesService;
use Capco\AppBundle\Following\OpinionActivitiesResolver;
use Capco\AppBundle\Following\ProposalActivitiesResolver;
use Capco\AppBundle\Notifier\FollowerNotifier;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class FollowerNotifierCommand extends Command
{
    protected static $defaultName = 'capco:follower-notifier';

    public function __construct(
        private readonly FollowerNotifier $followerNotifier,
        private readonly ProposalActivitiesResolver $proposalActivitiesResolver,
        private readonly OpinionActivitiesResolver $opinionActivitiesResolver,
        private readonly LoggerInterface $logger,
        private readonly ActivitiesService $activitiesService,
        ?string $name
    ) {
        parent::__construct(name: $name);
    }

    protected function configure()
    {
        $this->setName(name: 'capco:follower-notifier')
            ->addOption(
                name: 'time',
                shortcut: null,
                mode: InputOption::VALUE_OPTIONAL,
                description: '/!\ Should be used for CI only /!\ .The relative time you want to send email.',
                default: 'yesterday'
            )
            ->setDescription(description: 'Send an email to followers')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $relativeTime = $input->getOption(name: 'time');

        $followedProposalsByUserId = $this->proposalActivitiesResolver->getFollowedByUserId();

        $proposalActivities = $this->proposalActivitiesResolver->getActivitiesByRelativeTime(
            relativeTime: $relativeTime
        );

        $followedProposalsActivitiesByUserId = $this->proposalActivitiesResolver->getMatchingActivitiesByUserId(
            activitiesByUserId: $followedProposalsByUserId,
            proposalActivities: $proposalActivities
        );

        unset($proposalActivities);

        $followersWithOpinion = $this->opinionActivitiesResolver->getFollowedByUserId();

        $opinionActivities = $this->opinionActivitiesResolver->getActivitiesByRelativeTime(
            relativeTime: $relativeTime
        );

        $followedOpinionsActivitiesByUserId = $this->opinionActivitiesResolver->getMatchingActivitiesByUserId(
            activitiesByUserId: $followersWithOpinion,
            opinionActivities: $opinionActivities
        );

        $followedActivities = $this->activitiesService->mergeFollowedActivities(
            followedActivitiesLeft: $followedProposalsActivitiesByUserId,
            followedActivitiesRight: $followedOpinionsActivitiesByUserId
        );

        $this->followerNotifier->setSendAt(relativeTime: $relativeTime);

        foreach ($followedActivities as $userId => $activities) {
            $this->followerNotifier->onReportActivities(userActivity: $activities);
        }

        $nbNewsletters = \count(value: $followedActivities);

        /**
         * Prepare the notification.
         */
        $notification = sprintf('Notification correctly send to %s users', $nbNewsletters);
        $this->logger->info(message: $notification);

        $output->writeln(messages: '<info>' . $notification . '</info>');

        return 0;
    }
}
