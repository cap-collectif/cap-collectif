<?php

namespace spec\Capco\AppBundle\GraphQL\Resolver;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Debate\DebateOpinion;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Entity\OfficialResponse;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Repository\AbstractStepRepository;
use Capco\AppBundle\Repository\CASSSOConfigurationRepository;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Repository\Debate\DebateArticleRepository;
use Capco\AppBundle\Repository\DebateArgumentRepository;
use Capco\AppBundle\Repository\DebateOpinionRepository;
use Capco\AppBundle\Repository\DebateRepository;
use Capco\AppBundle\Repository\EventRepository;
use Capco\AppBundle\Repository\OfficialResponseRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\RequirementRepository;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\Manager\RepositoryManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query\FilterCollection;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class GlobalIdResolverSpec extends ObjectBehavior
{
    public function let(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        RequestStack $requestStack,
        ParticipantHelper $participantHelper,
        QuestionnaireResultsAccessResolver $resultsAccess
    ) {
        $this->beConstructedWith(
            $container,
            $logger,
            $entityManager,
            $repositoryManager,
            $requestStack,
            $participantHelper,
            $resultsAccess
        );
    }

    public function it_is_initializable(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager
    ) {
        $this->shouldHaveType(GlobalIdResolver::class);
    }

    public function it_can_resolve_a_global_id(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        EventRepository $eventRepo,
        Event $event,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(true);
        $filterCollection->disable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldBeCalled();
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldBeCalled();

        $event->canDisplay(null)->willReturn(true);
        $eventRepo->find(id: 'event1')->willReturn($event);

        $container->get(id: EventRepository::class)->willReturn($eventRepo);

        $repositoryManager->get(className: 'Event')->willReturn($eventRepo);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'Event', id: 'event1');

        $this->resolve($globalId, null)->shouldReturn($event);
    }

    public function it_always_resolve_when_acl_disabled(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        ProjectRepository $projectRepository,
        Project $project,
        FilterCollection $filterCollection,
        RepositoryManager $repositoryManager,
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $projectRepository->find(id: 'ProjectAccessibleForMeOnly')->willReturn($project);
        $container->get(id: ProjectRepository::class)->willReturn($projectRepository);

        $repositoryManager->get(className: 'Project')->willReturn($projectRepository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'Project', id: 'ProjectAccessibleForMeOnly');

        $context = new \ArrayObject(
            array: [
                'disable_acl' => true,
            ],
            flags: \ArrayObject::STD_PROP_LIST
        );

        $this->resolve($globalId, null, $context)->shouldReturn($project);
    }

    public function it_can_resolve_a_requirement(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        RequirementRepository $repository,
        Requirement $requirement,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'requirement1')->willReturn($requirement);
        $container->get(id: RequirementRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'Requirement')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'Requirement', id: 'requirement1');

        $this->resolve($globalId, null)->shouldReturn($requirement);
    }

    public function it_can_resolve_a_debate_step(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        AbstractStepRepository $repository,
        DebateStep $debateStep,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $debateStep->canDisplay(user: null)->willReturn(true);
        $repository->find(id: 'debateStepCannabis')->willReturn($debateStep);

        $container->get(id: AbstractStepRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'DebateStep')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'DebateStep', id: 'debateStepCannabis');

        $this->resolve($globalId, null)->shouldReturn($debateStep);
    }

    public function it_can_resolve_a_debate_opinion(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        DebateOpinionRepository $repository,
        DebateOpinion $debateOpinion,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'debateCannabisOpinion1')->willReturn($debateOpinion);
        $container->get(id: DebateOpinionRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'DebateOpinion')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'DebateOpinion', id: 'debateCannabisOpinion1');

        $this->resolve($globalId, null)->shouldReturn($debateOpinion);
    }

    public function it_can_resolve_a_debate_article(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        DebateArticleRepository $repository,
        DebateArticle $article,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'canabisArticleBfm')->willReturn($article);
        $container->get(id: DebateArticleRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'DebateArticle')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'DebateArticle', id: 'canabisArticleBfm');

        $this->resolve($globalId, null)->shouldReturn($article);
    }

    public function it_can_resolve_a_debate_argument(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        DebateArgumentRepository $repository,
        DebateArgument $argument,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'debateArgument1')->willReturn($argument);
        $container->get(id: DebateArgumentRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'DebateArgument')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'DebateArgument', id: 'debateArgument1');

        $this->resolve($globalId, null)->shouldReturn($argument);
    }

    public function it_can_resolve_a_debate_anonymous_argument(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        DebateArgumentRepository $repository,
        DebateAnonymousArgumentRepository $anonymousRepository,
        DebateAnonymousArgument $argument,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'debateArgument1')->willReturn(null);
        $anonymousRepository->find(id: 'debateArgument1')->willReturn($argument);

        $container->get(id: DebateArgumentRepository::class)->willReturn($repository);
        $container->get(id: DebateAnonymousArgumentRepository::class)->willReturn($anonymousRepository);

        $repositoryManager->get(className: 'DebateArgument')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'DebateArgument', id: 'debateArgument1');

        $this->resolve($globalId, null)->shouldReturn($argument);
    }

    public function it_can_resolve_a_debate(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        DebateRepository $repository,
        Debate $debate,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'debateCannabis')->willReturn($debate);
        $container->get(id: DebateRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'Debate')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'Debate', id: 'debateCannabis');

        $this->resolve($globalId, null)->shouldReturn($debate);
    }

    public function it_can_resolve_an_official_response(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        OfficialResponseRepository $repository,
        OfficialResponse $officialResponse,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $repository->find(id: 'officialResponse11')->willReturn($officialResponse);
        $container->get(id: OfficialResponseRepository::class)->willReturn($repository);

        $repositoryManager->get(className: 'OfficialResponse')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'OfficialResponse', id: 'officialResponse11');

        $this->resolve($globalId, null)->shouldReturn($officialResponse);
    }

    public function it_can_not_resolve_an_unknown_global_id(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        EntityRepository $repository,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $id = 'Unknoownnnn1';
        $globalId = GlobalId::toGlobalId(type: 'Unknoownnnn', id: $id);

        $repository->find(id: $id)->willReturn(null);
        $repository->find(id: $globalId)->willReturn(null);
        $container->get(id: Argument::any())->willReturn($repository);

        $logger->warning(message: 'Could not resolve node with uuid ' . $globalId)->shouldBeCalled();

        $this->resolve($globalId, null)->shouldReturn(null);
    }

    public function it_can_resolve_an_uuid(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        OpinionRepository $opinionRepo,
        Opinion $opinion,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $uuid = 'opinion1';
        $opinionRepo->find(id: $uuid)->willReturn($opinion);
        $container->get(id: OpinionRepository::class)->willReturn($opinionRepo);

        $this->resolve($uuid, null)->shouldReturn($opinion);
    }

    public function it_can_resolve_a_cas_sso_configuration(
        ContainerInterface $container,
        LoggerInterface $logger,
        EntityManagerInterface $entityManager,
        RepositoryManager $repositoryManager,
        CASSSOConfigurationRepository $repository,
        CASSSOConfiguration $casSSOConfiguration,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $id = 'casSSOConfigurationID';
        $container->get(id: CASSSOConfigurationRepository::class)->willReturn($repository);

        $repository->find(id: $id)->willReturn($casSSOConfiguration);

        $repositoryManager->get(className: 'CASSSOConfiguration')->willReturn($repository);
        $container->get(id: RepositoryManager::class)->willReturn($repositoryManager);

        $globalId = GlobalId::toGlobalId(type: 'CASSSOConfiguration', id: $id);

        $this->resolve($globalId, null)->shouldReturn($casSSOConfiguration);
    }

    public function it_can_not_resolve_an_unknown_uuid(
        EntityRepository $repository,
        ContainerInterface $container,
        LoggerInterface $logger,
        RepositoryManager $repositoryManager,
        EntityManagerInterface $entityManager,
        FilterCollection $filterCollection
    ) {
        $entityManager->getFilters()->willReturn($filterCollection);
        $filterCollection->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)->willReturn(false);
        $filterCollection->enable(name: ContributionCompletionStatusFilter::FILTER_NAME)->shouldNotBeCalled();

        $id = 'Unknoownnnn1';
        $repository->find(id: $id)->willReturn(null);

        $logger->warning(message: "Could not resolve node with uuid {$id}")->shouldBeCalled();

        $container->get(id: Argument::any())->willReturn($repository);

        $this->resolve($id, null)->shouldReturn(null);
    }
}
