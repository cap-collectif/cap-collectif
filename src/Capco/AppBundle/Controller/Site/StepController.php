<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Entity\Steps\DebateStep;
use Capco\AppBundle\Entity\Steps\OtherStep;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\Entity\Steps\RankingStep;
use Capco\AppBundle\Entity\Steps\SelectionStep;
use Capco\AppBundle\Enum\ViewConfiguration;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\Filter\ContributionCompletionStatusFilter;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Helper\ProjectHelper;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\OtherStepRepository;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\PresentationStepRepository;
use Capco\AppBundle\Repository\ReplyRepository;
use Capco\AppBundle\Search\OpinionSearch;
use Capco\AppBundle\Search\VersionSearch;
use Capco\AppBundle\Security\StepVoter;
use Capco\AppBundle\Service\ParticipantAuthentication;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Entity;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class StepController extends Controller
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly SerializerInterface $serializer,
        private readonly OpinionSearch $opinionSearch,
        private readonly VersionSearch $versionSearch,
        private readonly LocaleRepository $localeRepo,
        private readonly QuestionnaireResultsAccessResolver $questionnaireResultsAccessResolver,
        private readonly ParticipantAuthentication $participantAuthentication,
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly Manager $toggleManager
    ) {}

    /**
     * @Route("/project/{projectSlug}", name="app_project_show_project")
     * @Route("/project/{projectSlug}/", name="app_project_show_project_trailing_slash")
     *
     * @Entity("project", class="Capco\AppBundle\Entity\Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     */
    public function showProjectAction(Project $project): Response
    {
        $step = $project->getFirstStep();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        $route = match ($step->getType()) {
            'collect' => 'app_project_show_collect',
            'selection' => 'app_project_show_selection',
            'questionnaire' => 'app_project_show_questionnaire',
            'debate' => 'app_project_show_debate',
            'consultation' => 'app_project_show_consultation',
            'other' => 'app_project_show_step',
            'presentation' => 'app_project_show_presentation',
            default => null
        };

        if (!$route) {
            throw $this->createNotFoundException(message: 'Route not found');
        }

        return $this->redirectToRoute(route: $route, parameters: ['projectSlug' => $project->getSlug(), 'stepSlug' => $step->getSlug()]);
    }

    /**
     * @Route("/project/{projectSlug}/step/{stepSlug}", name="app_project_show_step")
     * @Route("/consultation/{projectSlug}/step/{stepSlug}", name="app_consultation_show_step")
     *
     * @Template("@CapcoApp/Step/show.html.twig")
     *
     * @Entity("project", class="Capco\AppBundle\Entity\Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\OtherStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     */
    public function showStepAction(Project $project, OtherStep $step)
    {
        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        return [
            'project' => $project,
            'currentStep' => $step,
        ];
    }

    /**
     * @Route("/project/{projectSlug}/presentation/{stepSlug}", name="app_project_show_presentation")
     *
     * @Template("@CapcoApp/Step/presentation.html.twig")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     */
    public function showPresentationAction(Project $project, string $stepSlug, PresentationStepRepository $presentationStepRepository, OtherStepRepository $otherStepRepository)
    {
        $viewer = $this->getUser();
        $projectSlug = $project->getSlug();
        $posts = $this->get(id: PostRepository::class)->getLastPublishedByProject($projectSlug, 2);
        $nbPosts = $this->get(id: PostRepository::class)->countSearchResults(null, $projectSlug);
        $showVotes = $this->get(id: ProjectHelper::class)->hasStepWithVotes($project);

        // after presentation steps migration to other steps the url is now /step/{slug} but we still want to support /presentation/{slug} for old url that have been already shared
        // so we redirect to /step/{slug} if the slug matches other step
        $otherStep = $otherStepRepository->getBySlug(slug: $stepSlug, projectSlug: $projectSlug);

        if ($otherStep) {
            if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $otherStep)) {
                return $this->redirect403();
            }

            return $this->redirectToRoute(route: 'app_project_show_step', parameters: [
                'projectSlug' => $projectSlug,
                'stepSlug' => $stepSlug,
            ]);
        }

        $presentationStep = $presentationStepRepository->getBySlug(slug: $stepSlug, projectSlug: $projectSlug);

        if (null === $presentationStep) {
            throw $this->createNotFoundException();
        }

        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $presentationStep)) {
            return $this->redirect403();
        }

        return [
            'project' => $project,
            'currentStep' => $presentationStep,
            'posts' => $posts,
            'nbPosts' => $nbPosts,
            'showVotes' => $showVotes,
        ];
    }

    /**
     * @Route("/consultation/{projectSlug}/presentation/{stepSlug}", name="app_consultation_show_presentation")
     */
    public function showPresentationDeprecatedAction(
        string $projectSlug,
        string $stepSlug
    ): RedirectResponse {
        return $this->redirectToRoute(
            route: 'app_project_show_presentation',
            parameters: compact('projectSlug', 'stepSlug')
        );
    }

    /**
     * @Route("/project/{projectSlug}/debate/{stepSlug}", name="app_project_show_debate")
     *
     * @Template("@CapcoApp/Step/debate.html.twig")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\DebateStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     */
    public function showDebateAction(Project $project, DebateStep $step)
    {
        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        return [
            'project' => $project,
            'currentStep' => $step,
        ];
    }

    /**
     * @deprecated
     * This step only used for:
     * - (Dev) https://capco.dev/project/croissance-innovation-disruption/ranking/classement-des-propositions-et-modifications
     * - (Prod) https://www.republique-numerique.fr/project/projet-de-loi-numerique/ranking/reponses-du-gouvernement
     * - (Prod) https://monterritoireendebat.fr/project/une-demarche-participative-pour-les-plages-de-demain/ranking/resultat-du-questionnaire-et-synthese-des-idees
     *
     * @Route("/project/{projectSlug}/ranking/{stepSlug}", name="app_project_show_ranking")
     * @Route("/consultation/{projectSlug}/ranking/{stepSlug}", name="app_consultation_show_ranking")
     *
     * @Template("@CapcoApp/Step/ranking.html.twig")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\RankingStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     */
    public function showRankingAction(Project $project, RankingStep $step)
    {
        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        $opinions = $this->opinionSearch
            ->getByCriteriaOrdered(
                filters: [
                    'project.id' => $project->getId(),
                ],
                order: 'popular',
                limit: 500
            )
            ->getEntities()
        ;

        $nbOpinionsToDisplay = $step->getNbOpinionsToDisplay() ?? 10;
        $nbVersionsToDisplay = $step->getNbVersionsToDisplay() ?? 10;

        $versions = $this->versionSearch
            ->getByCriteriaOrdered(
                filters: [
                    'project.id' => $project->getId(),
                ],
                order: 'popular',
                limit: 500
            )
            ->getEntities()
        ;

        return [
            'project' => $project,
            'currentStep' => $step,
            'opinions' => $opinions,
            'nbOpinionsToDisplay' => $nbOpinionsToDisplay,
            'versions' => $versions,
            'nbVersionsToDisplay' => $nbVersionsToDisplay,
        ];
    }

    /**
     * @Route("/project/{projectSlug}/ranking/{stepSlug}/opinions/{page}", name="app_project_show_opinions_ranking", requirements={"page" = "\d+"}, defaults={"page" = 1})
     * @Route("/consultation/{projectSlug}/ranking/{stepSlug}/opinions/{page}", name="app_consultation_show_opinions_ranking", requirements={"page" = "\d+"}, defaults={"page" = 1})
     *
     * @Template("@CapcoApp/Step/opinions_ranking.html.twig")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\RankingStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     */
    public function showOpinionsRankingAction(Project $project, RankingStep $step, mixed $page = 1)
    {
        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        $excludedAuthor = !$project->getIncludeAuthorInRanking()
            ? $project->getFirstAuthor()->getId()
            : null;

        $opinions = $this->get(id: OpinionRepository::class)->getEnabledByProject(
            $project,
            $excludedAuthor,
            true,
            10,
            $page
        );

        return [
            'project' => $project,
            'currentStep' => $step,
            'opinions' => $opinions,
            'page' => $page,
            'nbPage' => ceil(num: \count(value: $opinions) / 10),
        ];
    }

    /**
     * @Route("/project/{projectSlug}/ranking/{stepSlug}/versions/{page}", name="app_project_show_versions_ranking", requirements={"page" = "\d+"}, defaults={"page" = 1})
     * @Route("/consultation/{projectSlug}/ranking/{stepSlug}/versions/{page}", name="app_consultation_show_versions_ranking", requirements={"page" = "\d+"}, defaults={"page" = 1})
     *
     * @Template("@CapcoApp/Step/versions_ranking.html.twig")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\RankingStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     */
    public function showVersionsRankingAction(Project $project, RankingStep $step, mixed $page = 1)
    {
        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        $excludedAuthor = !$project->getIncludeAuthorInRanking()
            ? $project->getFirstAuthor()->getId()
            : null;

        $versions = $this->get(id: OpinionVersionRepository::class)->getEnabledByProject(
            $project,
            $excludedAuthor,
            true,
            10,
            $page
        );

        return [
            'project' => $project,
            'currentStep' => $step,
            'versions' => $versions,
            'page' => $page,
            'nbPage' => ceil(num: \count(value: $versions) / 10),
        ];
    }

    /**
     * @Route("/project/{projectSlug}/collect/{stepSlug}/", name="app_project_show_collect_trailing_slash", options={"i18n" = false})
     * @Route("/project/{projectSlug}/collect/{stepSlug}", name="app_project_show_collect")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\CollectStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Step/collect.html.twig")
     */
    public function showCollectStepAction(Project $project, CollectStep $step)
    {
        $viewer = $this->getUser();

        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        if (!$step->getProposalForm()) {
            throw $this->createNotFoundException();
        }

        if ($this->toggleManager->isActive(name: Manager::new_new_vote_step)) {
            // Nginx serves the Next.js view at the original URL.
            return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT);
        }

        return [
            'project' => $project,
            'currentStep' => $step,
        ];
    }

    /**
     * @Route("/project/{projectSlug}/questionnaire/{stepSlug}/replies/{replyId}", name="app_project_show_questionnaire_reply")
     * @Route("/project/{projectSlug}/questionnaire/{stepSlug}/", name="app_project_show_questionnaire_trailing_slash")
     * @Route("/project/{projectSlug}/questionnaire/{stepSlug}", name="app_project_show_questionnaire")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\QuestionnaireStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Step/questionnaire.html.twig")
     */
    public function showQuestionnaireStepAction(
        Request $request,
        Project $project,
        QuestionnaireStep $step,
        ?string $replyId = null
    ) {
        if (null !== $request->query->get(key: 'workflow') && $replyId) {
            return $this->redirectToRoute(route: 'requirements', parameters: [
                'stepId' => $step->getId(),
                'contributionId' => $replyId,
            ]);
        }

        $viewer = $this->getUser();
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        if ($replyId) {
            if ($this->em->getFilters()->isEnabled(name: ContributionCompletionStatusFilter::FILTER_NAME)) {
                $this->em->getFilters()->disable(name: ContributionCompletionStatusFilter::FILTER_NAME);
            }

            $decodedId = GlobalId::fromGlobalId(globalId: $replyId)['id'];
            $reply = $this->get(id: ReplyRepository::class)->find($decodedId);

            if (!$reply) {
                return $this->redirectToRoute(route: 'app_project_show_questionnaire', parameters: [
                    'projectSlug' => $project->getSlug(),
                    'stepSlug' => $step->getSlug(),
                ]);
            }

            try {
                $this->participantAuthentication->authenticate(request: $request);
                $hasAccess = $this->questionnaireResultsAccessResolver->canViewReply(reply: $reply, viewer: $viewer);
            } catch (ParticipantNotFoundException) {
                $hasAccess = false;
            }

            if (!$hasAccess) {
                return $this->redirectToRoute(route: 'app_project_show_questionnaire', parameters: [
                    'projectSlug' => $project->getSlug(),
                    'stepSlug' => $step->getSlug(),
                ]);
            }
        }

        $props = $this->serializer->serialize(
            data: [
                'step' => $step,
                'questionnaireId' => $step->getQuestionnaire()
                    ? GlobalId::toGlobalId(type: 'Questionnaire', id: $step->getQuestionnaire()->getId())
                    : null,
                'stepId' => GlobalId::toGlobalId(type: 'QuestionnaireStep', id: $step->getId()),
                'projectSlug' => $project->getSlug(),
                'projectId' => GlobalId::toGlobalId(type: 'Project', id: $project->getId()),
                'platformLocale' => $this->localeRepo->getDefaultCode(),
            ],
            format: 'json',
            context: [
                'groups' => ['Questionnaires', 'Questions', 'QuestionnaireSteps', 'Steps'],
            ]
        );

        return [
            'project' => $project,
            'currentStep' => $step,
            'props' => $props,
        ];
    }

    /**
     * @Route("/project/{projectSlug}/selection/{stepSlug}/", name="app_project_show_selection_trailing_slash", options={"i18n" = false})
     * @Route("/project/{projectSlug}/selection/{stepSlug}", name="app_project_show_selection")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\SelectionStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Step/selection.html.twig")
     */
    public function showSelectionStepAction(Project $project, SelectionStep $step)
    {
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        if ($this->toggleManager->isActive(name: Manager::new_new_vote_step)) {
            // Nginx serves the Next.js view at the original URL.
            return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT);
        }

        return [
            'project' => $project,
            'currentStep' => $step,
            'proposalForm' => null,
        ];
    }

    /**
     * @Route("/project/{projectSlug}/vote/{stepSlug}", name="app_project_show_vote")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping" = {"projectSlug": "slug"}, "repository_method"= "getOneWithoutVisibility", "map_method_signature" = true})
     * @Entity("step", class="CapcoAppBundle:Steps\SelectionStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Step/vote.html.twig")
     */
    public function showVoteStepAction(Project $project, SelectionStep $step)
    {
        if (!$this->authorizationChecker->isGranted(StepVoter::VIEW, $step)) {
            return $this->redirect403();
        }

        return [
            'project' => $project,
            'currentStep' => $step,
            'proposalForm' => null,
            'isMapView' => ViewConfiguration::MAP === $step->getMainView(),
        ];
    }

    /**
     * @Route("/project/{projectSlug}/consultation/{stepSlug}/consultation/{consultationSlug}", name="app_project_consultations_show_consultation")
     * @Route("/projects/{projectSlug}/consultation/{stepSlug}", name="app_project_show")
     * @Route("/project/{projectSlug}/consultation/{stepSlug}", name="app_project_show_consultation")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={
     *    "mapping": {"projectSlug": "slug"},
     *    "repository_method"="getOneWithoutVisibility",
     *    "map_method_signature" = true
     * })
     * @Entity("step", class="CapcoAppBundle:Steps\ConsultationStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     * @Entity("consultation", class="CapcoAppBundle:Consultation", options={
     *    "mapping": {"stepSlug": "stepSlug", "projectSlug": "projectSlug", "consultationSlug": "consultationSlug"},
     *    "repository_method"="findOneBySlugs",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Consultation/show.html.twig")
     */
    public function showConsultationAction(
        Project $project,
        ConsultationStep $step,
        ?Consultation $consultation = null
    ) {
        if (!$step->canDisplay(user: $this->getUser())) {
            $error = $this->translator->trans(id: 'project.error.not_found', parameters: [], domain: 'CapcoAppBundle');

            throw new ProjectAccessDeniedException(message: $error);
        }

        $isMultiConsultation = $step->isMultiConsultation();

        if (!$consultation && $isMultiConsultation) {
            return $this->redirectToRoute(route: 'app_project_show_consultations', parameters: [
                'stepSlug' => $step->getSlug(),
                'projectSlug' => $project->getSlug(),
            ]);
        }

        // To keep the same old URI to handle consultation show and supporting the new URI for showing a consultation
        // with a slug, we have to handle both case. If the step has only 1 consultation, we should keep the old behaviour
        if ($step->getFirstConsultation()) {
            $consultationSlug = $consultation
                ? $consultation->getSlug()
                : $step->getFirstConsultation()->getSlug();
        } else {
            $consultationSlug = $consultation ? $consultation->getSlug() : null;
        }

        $cstepGlobalId = GlobalId::toGlobalId(type: 'ConsultationStep', id: $step->getId());

        return [
            'project' => $project,
            'currentStep' => $step,
            'consultation' => $consultation ?? $step->getFirstConsultation(),
            'navigationStepProps' => [
                'id' => $cstepGlobalId,
                'consultationSlug' => $consultationSlug,
            ],
            'stepProps' => [
                'id' => $cstepGlobalId,
                'consultationSlug' => $consultationSlug,
                'isMultiConsultation' => $isMultiConsultation,
            ],
        ];
    }

    /**
     * @Route("/project/{projectSlug}/consultation/{stepSlug}/consultations", name="app_project_show_consultations")
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={
     *    "mapping": {"projectSlug": "slug"},
     *    "repository_method"="getOneWithoutVisibility",
     *    "map_method_signature" = true
     * })
     * @Entity("step", class="CapcoAppBundle:Steps\ConsultationStep", options={
     *    "mapping": {"stepSlug": "slug", "projectSlug": "projectSlug"},
     *    "repository_method"="getOneBySlugAndProjectSlug",
     *    "map_method_signature"=true
     * })
     *
     * @Template("@CapcoApp/Consultation/list.html.twig")
     */
    public function showConsultationsAction(Project $project, ConsultationStep $step)
    {
        if (!$step->canDisplay(user: $this->getUser())) {
            $error = $this->translator->trans(id: 'project.error.not_found', parameters: [], domain: 'CapcoAppBundle');

            throw new ProjectAccessDeniedException(message: $error);
        }

        if (!$step->isMultiConsultation()) {
            return $this->redirectToRoute(route: 'app_project_show_consultation', parameters: [
                'stepSlug' => $step->getSlug(),
                'projectSlug' => $project->getSlug(),
            ]);
        }

        return [
            'project' => $project,
            'currentStep' => $step,
            'stepProps' => [
                'id' => GlobalId::toGlobalId(type: 'ConsultationStep', id: $step->getId()),
            ],
        ];
    }

    private function redirect403(): Response
    {
        $viewer = $this->getUser();
        if (!$viewer) {
            return $this->render(view: '@CapcoApp/Project/403_auth.html.twig', parameters: [], response: new Response(content: '', status: Response::HTTP_FORBIDDEN));
        }

        throw new ProjectAccessDeniedException();
    }
}
