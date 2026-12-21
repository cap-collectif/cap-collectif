<?php

namespace Capco\AppBundle\Following;

use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\PostAuthor;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\DataLoader\Proposal\ProposalCurrentVotableStepDataLoader;
use Capco\AppBundle\GraphQL\Resolver\Media\MediaUrlResolver;
use Capco\AppBundle\Model\UserActivity;
use Capco\AppBundle\Repository\FollowerRepository;
use Capco\AppBundle\Repository\OfficialResponseRepository;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ProposalFormRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ProposalActivitiesResolver extends ActivitiesResolver
{
    final public const NOT_FOLLOWED = 0;
    final public const ACTIVITIES = ['comments', 'votes', 'lastStep', 'posts', 'officialResponses'];

    public function __construct(
        protected FollowerRepository $followerRepository,
        protected ProposalRepository $proposalRepository,
        private readonly PostRepository $postRepository,
        protected ProposalFormRepository $proposalFormRepository,
        protected ProjectRepository $projectRepository,
        private readonly OfficialResponseRepository $officialResponseRepository,
        protected LoggerInterface $logger,
        protected RouterInterface $router,
        private readonly ProposalCurrentVotableStepDataLoader $proposalCurrentVotableStepDataLoader,
        private readonly MediaUrlResolver $mediaUrlResolver
    ) {}

    /**
     * @return array<string, UserActivity>
     */
    public function getFollowedByUserId(): array
    {
        $followers = $this->followerRepository->findAllWhereProposalDeleteAtIsNull();
        $followersWithActivities = [];

        /** @var Follower $follower */
        foreach ($followers as $follower) {
            try {
                $proposalId = $follower->getProposal()->getId();
                $user = $follower->getUser();
                $userId = $user->getId();
            } catch (\RuntimeException $e) {
                $this->logger->error(message: __METHOD__ . ' ' . $e->getMessage());

                continue;
            }
            if (!$this->isUserEmailValid(user: $user)) {
                $this->logger->warning(
                    message: sprintf(
                        '%s doesn\'t have a valid email %s',
                        $user->getUsername(),
                        $user->getEmailCanonical()
                    )
                );

                continue;
            }
            if (!isset($followersWithActivities[$userId])) {
                $unfollowingPage = $this->router->generate(
                    name: 'capco_profile_followings_login',
                    parameters: ['token' => $user->getNotificationsConfiguration()->getUnsubscribeToken()],
                    referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                );
                $userActivity = new UserActivity();
                $userActivity->setId(id: $userId);
                $userActivity->setEmail(email: $user->getEmailCanonical());
                $userActivity->setUsername(username: $user->getUsername());
                $userActivity->setFirstname(firstname: $user->getFirstname());
                $userActivity->setLastname(lastname: $user->getLastname());
                $userActivity->setLocale(locale: $user->getLocale());
                $userActivity->addUserProposal(proposalId: $proposalId, notifiedOf: $follower->getNotifiedOf());
                $userActivity->setUrlManagingFollowings(urlManagingFollowings: $unfollowingPage);
                // @var UserActivity $followersWithActivities[$userId]
                $followersWithActivities[$userId] = $userActivity;

                continue;
            }
            $followersWithActivities[$userId]->addUserProposal(
                proposalId: $proposalId,
                notifiedOf: $follower->getNotifiedOf()
            );
        }

        return $followersWithActivities;
    }

    public function canDisplayProposalVotes(Proposal $proposal): bool
    {
        $currentVotableStep = $this->proposalCurrentVotableStepDataLoader->resolve(proposal: $proposal);
        if (
            $currentVotableStep
            && ($currentVotableStep->isCollectStep() || $currentVotableStep->isSelectionStep())
        ) {
            return $currentVotableStep->canDisplayBallot();
        }

        return true;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getActivitiesByRelativeTime(string $relativeTime = 'yesterday'): array
    {
        $yesterdayMidnight = new \DateTime(datetime: $relativeTime . ' midnight');
        $yesterdayLasTime = new \DateTime(datetime: $relativeTime . ' 23:59');
        $twentyFourHoursInterval = new \DateInterval(duration: 'PT24H');
        $proposalForms = $this->proposalFormRepository->findAll();
        $proposalActivities = [];

        /** @var ProposalForm $proposalForm */
        foreach ($proposalForms as $proposalForm) {
            $proposals = $proposalForm->getProposals();

            /** @var Proposal $proposal */
            foreach ($proposals as $proposal) {
                $currentProposal = [];
                $proposalId = $proposal->getId();
                $proposalCommentYesterdays = $this->proposalRepository->countProposalCommentsCreatedBetween(
                    from: $yesterdayMidnight,
                    to: $yesterdayLasTime,
                    proposalId: $proposalId
                );
                $proposalVotesInYesterday = $this->canDisplayProposalVotes(proposal: $proposal)
                    ? $this->proposalRepository->countProposalVotesCreatedBetween(
                        from: $yesterdayMidnight,
                        to: $yesterdayLasTime,
                        proposalId: $proposalId
                    )
                    : [['sVotes' => 0, 'cVotes' => 0]];
                $proposalStepInYesterday = $this->proposalRepository->proposalStepChangedBetween(
                    from: $yesterdayMidnight,
                    to: $yesterdayLasTime,
                    proposalId: $proposalId
                );
                $proposalBlogPostInYesterday = $this->postRepository->getProposalBlogPostPublishedBetween(
                    from: $yesterdayMidnight,
                    to: $yesterdayLasTime,
                    proposalId: $proposalId
                );
                $posts = [];
                foreach ($proposalBlogPostInYesterday as $key => $post) {
                    $posts[$key] = $this->getPostActivity(post: $post, proposal: $proposal);
                }
                $currentProposal['posts'] = $posts ?: false;
                $currentProposal[
                    'officialResponses'
                ] = $this->officialResponseRepository->countPublishedBetween(
                    from: $yesterdayMidnight,
                    to: $yesterdayLasTime,
                    proposalId: $proposalId
                );

                $currentProposal['title'] = $proposal->getTitle();
                $currentProposal['image'] = $proposal->getMedia()
                    ? $this->mediaUrlResolver->__invoke(media: $proposal->getMedia())
                    : null;
                $currentProposal['category'] = $proposal->getCategory()
                    ? [
                        'color' => $proposal->getCategory()->getColor(),
                        'icon' => $proposal->getCategory()->getIcon(),
                    ]
                    : null;
                $currentProposal['link'] = $proposal->getProject()
                    ? $this->router->generate(
                        name: 'app_project_show_proposal',
                        parameters: [
                            'projectSlug' => $proposal->getProject()->getSlug(),
                            'stepSlug' => $proposal->getStep()->getSlug(),
                            'proposalSlug' => $proposal->getSlug(),
                        ],
                        referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                    )
                    : $this->router->generate(
                        name: 'app_homepage',
                        parameters: [],
                        referenceType: UrlGeneratorInterface::ABSOLUTE_URL
                    );
                $currentProposal['isUpdated'] = $proposal->isUpdatedInLastInterval(
                    dateSince: $yesterdayLasTime,
                    interval: $twentyFourHoursInterval
                );
                $currentProposal['isDeleted'] = $proposal->isDeletedInLastInterval(
                    dateSince: $yesterdayLasTime,
                    interval: $twentyFourHoursInterval
                );
                $currentProposal['comments'] = (int) $proposalCommentYesterdays[0]['countComment'];
                $currentProposal['votes']
                    = $proposalVotesInYesterday[0]['sVotes'] + $proposalVotesInYesterday[0]['cVotes'];
                $currentProposal['lastStep'] = !empty($proposalStepInYesterday)
                    ? $proposalStepInYesterday[0]
                    : false;
                $currentProposal['projectId'] = $proposal->getProject()
                    ? $proposal->getProject()->getId()
                    : '';

                $currentProposal['countActivities'] = $this->countActivities(activities: $currentProposal);
                if (0 === $currentProposal['countActivities']) {
                    unset($currentProposal);
                } else {
                    $proposalActivities[$proposalId] = $currentProposal;
                }
            }
        }

        unset($currentProposal, $proposals);

        return $proposalActivities;
    }

    public function getMatchingActivitiesByUserId(
        array $activitiesByUserId,
        array $proposalActivities
    ): array {
        /** @var UserActivity $userActivity * */
        foreach ($activitiesByUserId as $userId => $userActivity) {
            if (!$userActivity->hasProposal()) {
                unset($activitiesByUserId[$userId]);

                continue;
            }

            foreach ($userActivity->getUserProposals() as $proposalId => $notifiedOf) {
                if (isset($proposalActivities[$proposalId])) {
                    $proposal = $proposalActivities[$proposalId];
                    if (isset($proposal['countActivities']) && 0 === $proposal['countActivities']) {
                        continue;
                    }
                    $project = $this->projectRepository->find(id: $proposal['projectId']);
                    if ($project) {
                        if (FollowerNotifiedOfInterface::MINIMAL === $notifiedOf) {
                            $proposal['comments'] = self::NOT_FOLLOWED;
                            $proposal['votes'] = self::NOT_FOLLOWED;
                        }
                        if (FollowerNotifiedOfInterface::ESSENTIAL === $notifiedOf) {
                            $proposal['votes'] = self::NOT_FOLLOWED;
                        }

                        $proposal['countActivities'] = $this->countActivities(activities: $proposal);
                        if (0 === $proposal['countActivities']) {
                            continue;
                        }
                        $currentProject = [];
                        if ($userActivity->getUserProject(projectId: $proposal['projectId'])) {
                            $currentProject = $userActivity->getUserProject(projectId: $proposal['projectId']);
                        }

                        $currentProject['proposals'][$proposalId] = $proposal;
                        $currentProject['projectTitle'] = $project->getTitle();

                        $userActivity->addUserProject(userProject: $currentProject, projectId: $proposal['projectId']);
                    }
                }
            }

            foreach ($userActivity->getUserProjects() as $projectId => $project) {
                if (empty($project['proposals'])) {
                    $userActivity->removeUserProject(projectId: $projectId);

                    continue;
                }
                foreach ($project['proposals'] as $proposal) {
                    $project['countActivities'] ??= 0;
                    $project['countActivities'] += $proposal['countActivities'];
                    $userActivity->addUserProject(userProject: $project, projectId: $projectId);
                }
            }
            $userActivity->setUserProposals(userProposals: []);
            // check if user got a project and remove user without project
            if (!$userActivity->hasUserProject()) {
                unset($activitiesByUserId[$userId]);

                continue;
            }
            $activitiesByUserId[$userId] = $userActivity;
        }

        return $activitiesByUserId;
    }

    /**
     * @return array{title: ?string, abstract: string, link: string, image: ?string, authorName: ?string, isPublishedByProposalAuthor: bool}
     */
    private function getPostActivity(Post $post, Proposal $proposal): array
    {
        $proposalAuthor = $proposal->getAuthor();
        $authors = array_values(array: $post->getAuthors()->toArray());
        $proposalAuthorAsPostAuthor = null === $proposalAuthor
            ? null
            : array_values(array: array_filter(
                array: $authors,
                callback: static fn (PostAuthor $author): bool => $author->getAuthor() === $proposalAuthor
            ))[0] ?? null;
        // Display the proposal author when they co-signed the post, so the badge matches the displayed name
        $displayedAuthor = $proposalAuthorAsPostAuthor ?? $authors[0] ?? null;

        return [
            'title' => $post->getTitle(),
            'abstract' => (string) $post->getAbstractOrBeginningOfTheText(),
            'link' => $this->router->generate(
                name: 'app_blog_show',
                parameters: ['slug' => $post->getSlug()],
                referenceType: UrlGeneratorInterface::ABSOLUTE_URL
            ),
            'image' => $post->getMedia() ? $this->mediaUrlResolver->__invoke(media: $post->getMedia()) : null,
            'authorName' => $displayedAuthor?->getUsername(),
            'isPublishedByProposalAuthor' => null !== $proposalAuthorAsPostAuthor,
        ];
    }
}
