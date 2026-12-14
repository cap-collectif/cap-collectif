<?php

namespace Capco\AppBundle\Following;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Capco\AppBundle\GraphQL\Resolver\Opinion\OpinionUrlResolver;
use Capco\AppBundle\Model\UserActivity;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVoteRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Resolver\UrlArrayResolver;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class OpinionActivitiesResolver extends ActivitiesResolver
{
    final public const NOT_FOLLOWED = 0;
    final public const ACTIVITIES = [
        'isUpdated',
        'isTrashed',
        'argumentFor',
        'argumentAgainst',
        'voteOk',
        'voteNok',
        'voteMitige',
    ];

    protected $followerRepository;
    protected $projectRepository;
    protected $logger;
    protected $router;
    protected $opinionRepository;
    protected $opinionVoteRepository;
    protected $argumentRepository;
    protected $urlArrayResolver;
    protected $opinionUrlResolver;

    public function __construct(
        FollowerRepository $followerRepository,
        ProjectRepository $projectRepository,
        LoggerInterface $logger,
        RouterInterface $router,
        OpinionRepository $opinionRepository,
        OpinionVoteRepository $opinionVoteRepository,
        ArgumentRepository $argumentRepository,
        UrlArrayResolver $urlArrayResolver,
        OpinionUrlResolver $opinionUrlResolver
    ) {
        $this->followerRepository = $followerRepository;
        $this->projectRepository = $projectRepository;
        $this->logger = $logger;
        $this->router = $router;
        $this->opinionRepository = $opinionRepository;
        $this->opinionVoteRepository = $opinionVoteRepository;
        $this->argumentRepository = $argumentRepository;
        $this->urlArrayResolver = $urlArrayResolver;
        $this->opinionUrlResolver = $opinionUrlResolver;
    }

    public function getFollowedByUserId(): array
    {
        $followers = $this->followerRepository->findAllWithOpinion();
        $followersWithActivities = [];

        // @var Follower
        foreach ($followers as $follower) {
            try {
                $opinionId = $follower->getOpinion()->getId();
                $user = $follower->getUser();
                $userId = $user->getId();
            } catch (\RuntimeException $e) {
                $this->logger->error(__METHOD__ . ' ' . $e->getMessage());

                continue;
            }

            // Check if the email is valid.
            if (!$this->isUserEmailValid(user: $user)) {
                $this->logger->warning(
                    sprintf(
                        '%s doesn\'t have a valid email %s',
                        $user->getUsername(),
                        $user->getEmailCanonical()
                    )
                );

                continue;
            }

            if (!isset($followersWithActivities[$userId])) {
                $unfollowingPage = $this->router->generate(
                    'capco_profile_followings_login',
                    ['token' => $user->getNotificationsConfiguration()->getUnsubscribeToken()],
                    UrlGeneratorInterface::ABSOLUTE_URL
                );

                // Create a new Activity for the User.
                $userActivity = new UserActivity();
                $userActivity->setId(id: $userId);
                $userActivity->setEmail(email: $user->getEmailCanonical());
                $userActivity->setUsername(username: $user->getUsername());
                $userActivity->setFirstname(firstname: $user->getFirstname());
                $userActivity->setLastname(lastname: $user->getLastname());
                $userActivity->setLocale(locale: $user->getLocale());
                $userActivity->addUserOpinion(opinionId: $opinionId, notifiedOf: $follower->getNotifiedOf());
                $userActivity->setUrlManagingFollowings(urlManagingFollowings: $unfollowingPage);

                // Add the activity to the user.
                $followersWithActivities[$userId] = $userActivity;
            } else {
                $followersWithActivities[$userId]->addUserOpinion(
                    opinionId: $opinionId,
                    notifiedOf: $follower->getNotifiedOf()
                );
            }
        }

        return $followersWithActivities;
    }

    public function getActivitiesByRelativeTime(string $relativeTime = 'yesterday'): array
    {
        $yesterdayMidnight = new \DateTime(datetime: $relativeTime . ' midnight');
        $yesterdayLasTime = new \DateTime(datetime: $relativeTime . ' 23:59');
        $twentyFourHoursInterval = new \DateInterval(duration: 'PT24H');

        $opinionActivities = [];

        $opinions = $this->opinionRepository->findBy([
            'published' => 1,
        ]);

        // @var \Capco\AppBundle\Entity\Opinion
        foreach ($opinions as $opinion) {
            $currentOpinion = [];
            $opinionId = $opinion->getId();

            $opinionForArgumentsYesterday = $this->argumentRepository->countForPublishedBetweenByOpinion(
                $yesterdayMidnight,
                $yesterdayLasTime,
                $opinionId
            );

            $opinionAgainstArgumentsYesterday = $this->argumentRepository->countAgainstPublishedBetweenByOpinion(
                $yesterdayMidnight,
                $yesterdayLasTime,
                $opinionId
            );

            $opinionOkVotesYesterday = $this->opinionVoteRepository->countOkVotePublishedBetweenByOpinion(
                $yesterdayMidnight,
                $yesterdayLasTime,
                $opinionId
            );

            $opinionNOkVotesYesterday = $this->opinionVoteRepository->countNOkVotePublishedBetweenByOpinion(
                $yesterdayMidnight,
                $yesterdayLasTime,
                $opinionId
            );

            $opinionMitigeVotesYesterday = $this->opinionVoteRepository->countMitigeVotePublishedBetweenByOpinion(
                $yesterdayMidnight,
                $yesterdayLasTime,
                $opinionId
            );

            $currentOpinion['title'] = $opinion->getTitle();
            $currentOpinion['link'] = $this->opinionUrlResolver->__invoke($opinion);
            $currentOpinion['argumentFor'] = $opinionForArgumentsYesterday;
            $currentOpinion['argumentAgainst'] = $opinionAgainstArgumentsYesterday;
            $currentOpinion['voteOk'] = $opinionOkVotesYesterday;
            $currentOpinion['voteNok'] = $opinionNOkVotesYesterday;
            $currentOpinion['voteMitige'] = $opinionMitigeVotesYesterday;

            $currentOpinion['isUpdated'] = $opinion->isUpdatedInLastInterval(
                $yesterdayLasTime,
                $twentyFourHoursInterval
            );

            $currentOpinion['isTrashed'] = $opinion->isTrashedInLastInterval(
                $yesterdayLasTime,
                $twentyFourHoursInterval
            );

            $currentOpinion['projectId'] = $opinion->getProject()
                ? $opinion->getProject()->getId()
                : null;

            $currentOpinion['countActivities'] = $this->countActivities(activities: $currentOpinion);

            // If there is 0 activity, don't add it to array.
            if (0 === $currentOpinion['countActivities']) {
                unset($currentOpinion);
            } else {
                $opinionActivities[$opinionId] = $currentOpinion;
            }
        }
        unset($currentOpinion);

        return $opinionActivities;
    }

    public function getMatchingActivitiesByUserId(
        array $activitiesByUserId,
        array $opinionActivities
    ): array {
        // @var UserActivity
        foreach ($activitiesByUserId as $userId => $userActivity) {
            if (!$userActivity->hasOpinion()) {
                unset($activitiesByUserId[$userId]);

                continue;
            }

            foreach ($userActivity->getUserOpinions() as $opinionId => $notifiedOf) {
                if (!isset($opinionActivities[$opinionId])) {
                    continue;
                }

                $opinion = $opinionActivities[$opinionId];

                if (isset($opinion['countActivities']) && 0 === $opinion['countActivities']) {
                    continue;
                }

                $project = $this->projectRepository->find($opinion['projectId']);

                if (!$project) {
                    continue;
                }

                if (FollowerNotifiedOfInterface::MINIMAL === $notifiedOf) {
                    $opinion['argumentFor'] = self::NOT_FOLLOWED;
                    $opinion['argumentAgainst'] = self::NOT_FOLLOWED;
                }

                if (
                    \in_array(needle: $notifiedOf, haystack: [
                        FollowerNotifiedOfInterface::ESSENTIAL,
                        FollowerNotifiedOfInterface::MINIMAL,
                    ])
                ) {
                    $opinion['voteOk'] = self::NOT_FOLLOWED;
                    $opinion['voteNok'] = self::NOT_FOLLOWED;
                    $opinion['voteMitige'] = self::NOT_FOLLOWED;
                }

                $opinion['countActivities'] = $this->countActivities(activities: $opinion);
                if (0 === $opinion['countActivities']) {
                    continue;
                }

                $currentProject = [];
                if ($userActivity->getUserProject($opinion['projectId'])) {
                    $currentProject = $userActivity->getUserProject($opinion['projectId']);
                }

                $currentProject['opinions'][$opinionId] = $opinion;
                $currentProject['projectTitle'] = $project->getTitle();

                $userActivity->addUserProject($currentProject, $opinion['projectId']);
            }

            foreach ($userActivity->getUserProjects() as $projectId => $project) {
                if (empty($project['opinions'])) {
                    $userActivity->removeUserProject($projectId);

                    continue;
                }

                foreach ($project['opinions'] as $opinionId => $opinion) {
                    if (!isset($project['countActivities'])) {
                        $project['countActivities'] = 0;
                    }
                    $project['countActivities'] += $opinion['countActivities'];
                    $userActivity->addUserProject($project, $projectId);
                }
            }

            $userActivity->setUserOpinions([]);

            // Check if user got a project and remove user without project.
            if (!$userActivity->hasUserProject()) {
                unset($activitiesByUserId[$userId]);

                continue;
            }
            $activitiesByUserId[$userId] = $userActivity;
        }

        return $activitiesByUserId;
    }
}
