<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Command\ExportAnalysisCSVCommand;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Form\ProjectSearchType;
use Capco\AppBundle\GraphQL\Resolver\Project\ProjectUrlResolver;
use Capco\AppBundle\Helper\ProjectHelper;
use Capco\AppBundle\Repository\ArgumentRepository;
use Capco\AppBundle\Repository\DebateArgumentRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionVersionRepository;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\SourceRepository;
use Capco\AppBundle\Resolver\ContributionResolver;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Entity;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class ProjectController extends Controller
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        protected RouterInterface $router,
        private readonly ProjectUrlResolver $projectUrlResolver,
        private readonly SiteParameterResolver $siteParameterResolver,
        private readonly ProjectRepository $projectRepository,
        private readonly OpinionRepository $opinionRepository,
        private readonly OpinionVersionRepository $opinionVersionRepository,
        private readonly ArgumentRepository $argumentRepository,
        private readonly SourceRepository $sourceRepository,
        private readonly ContributionResolver $contributionResolver,
        private readonly ProjectHelper $projectHelper,
        private readonly PostRepository $postRepository,
        private readonly string $exportDir,
        private readonly DebateArgumentRepository $debateArgumentRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ) {}

    /**
     * @Template("@CapcoApp/Project/lastProjects.html.twig")
     *
     * @return array<string, mixed>
     */
    public function lastProjectsAction(int $max = 4, int $offset = 0)
    {
        $props = $this->get(id: 'serializer')->serialize(
            [
                'projects' => $this->projectRepository->getLastPublished(
                    limit: $max,
                    offset: $offset,
                    viewer: $this->getUser()
                ),
            ],
            'json',
            ['Projects', 'Steps', 'UserDetails', 'StepTypes', 'ThemeDetails', 'ProjectType']
        );

        return ['props' => $props];
    }

    /**
     * @Route("/projects/{projectSlug}/votes", name="app_project_show_user_votes")
     *
     * @Entity("project", options={"mapping": {"projectSlug": "slug"}})
     *
     * @Template("@CapcoApp/Project/show_user_votes.html.twig")
     *
     * @return array<string, Project>
     */
    public function showUserVotesAction(Project $project, Manager $toggleManager)
    {
        // The new vote step (new_new_vote_step) replaces this page
        if ($toggleManager->isActive(name: Manager::new_new_vote_step)) {
            throw $this->createNotFoundException();
        }

        return ['project' => $project];
    }

    /**
     * @Route("/projects/{projectSlug}/trashed", name="app_project_show_trashed", defaults={"_feature_flags" = "project_trash"} )
     * @Route("/consultations/{projectSlug}/trashed", name="app_consultation_show_trashed", defaults={"_feature_flags" = "project_trash"} )
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     *
     * @Template("@CapcoApp/Project/show_trashed.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showTrashedAction(Project $project)
    {
        if (!$project->viewerCanSee(viewer: $this->getUser())) {
            throw $this->createNotFoundException(message: $this->translator->trans(id: 'project.error.not_found', parameters: [], domain: 'CapcoAppBundle'));
        }

        $opinions = $this->opinionRepository->getTrashedByProject(project: $project);
        $versions = $this->opinionVersionRepository->getTrashedByProject(project: $project);
        $arguments = $this->argumentRepository->getTrashedByProject(project: $project);
        $debateArguments = $this->debateArgumentRepository->getTrashedByProject(project: $project);
        $sources = $this->sourceRepository->getTrashedByProject(project: $project);

        return [
            'project' => $project,
            'opinions' => $opinions,
            'versions' => $versions,
            'arguments' => $arguments,
            'debateArguments' => $debateArguments,
            'sources' => $sources,
            'argumentsLabels' => Argument::$argumentTypesLabels,
        ];
    }

    /**
     * Legacy URL to avoid 404s.
     *
     * @Route("/projects/{projectSlug}/events", name="app_project_show_events", defaults={"_feature_flags" = "calendar"})
     * @Route("/consultations/{projectSlug}/events", name="app_consultation_show_events", defaults={"_feature_flags" = "calendar"})
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     */
    public function showEventsAction(Project $project)
    {
        return new RedirectResponse(
            url: $this->generateUrl(route: 'app_event')
                . '?projectId='
                . GlobalId::toGlobalId(type: 'Project', id: $project->getId())
        );
    }

    /**
     * @Route("/projects/{projectSlug}/posts/{page}", name="app_project_show_posts", requirements={"page" = "\d+"}, defaults={"_feature_flags" = "blog", "page" = 1} )
     * @Route("/consultations/{projectSlug}/posts/{page}", name="app_consultation_show_posts", requirements={"page" = "\d+"}, defaults={"_feature_flags" = "blog", "page" = 1} )
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     *
     * @Template("@CapcoApp/Project/show_posts.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showPostsAction(Project $project, mixed $page)
    {
        $pagination = $this->siteParameterResolver->getValue(key: 'blog.pagination.size');

        $posts = $this->postRepository->getSearchResults(
            nbByPage: $pagination,
            page: $page,
            themeTranslationSlug: null,
            projectSlug: $project->getSlug(),
            displayedOnBlog: null,
            viewer: $this->getUser()
        );

        // Avoid division by 0 in nbPage calculation
        $nbPage = 1;
        if (null !== $pagination && 0 !== $pagination) {
            $nbPage = ceil(num: \count(value: $posts) / $pagination);
        }

        return [
            'project' => $project,
            'posts' => $posts,
            'page' => $page,
            'nbPage' => $nbPage,
            'currentStep' => 'posts_step',
        ];
    }

    /**
     * @Route("/projects/{projectSlug}/participants/{page}", name="app_project_show_contributors", requirements={"page" = "\d+"}, defaults={"page" = 1}, options={"i18n" = true})
     * @Route("/consultations/{projectSlug}/participants/{page}", name="app_consultation_show_contributors",
     *    requirements={"page" = "\d+"}, defaults={"page" = 1}, options={"i18n" = true})
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     *
     * @Template("@CapcoApp/Project/show_contributors.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showContributorsAction(Project $project, mixed $page)
    {
        $pagination = $this->siteParameterResolver->getValue(key: 'contributors.pagination');

        $contributors = $this->contributionResolver->getProjectContributorsOrdered(
            project: $project,
            excludePrivate: true,
            pagination: $pagination,
            page: $page
        );

        // Avoid division by 0 in nbPage calculation
        $nbPage = 1;
        if (null !== $pagination && 0 !== $pagination) {
            $nbPage = ceil(num: \count(value: $contributors) / $pagination);
        }

        $showVotes = $this->projectHelper->hasStepWithVotes(project: $project);

        return [
            'project' => $project,
            'contributors' => $contributors,
            'page' => $page,
            'pagination' => $pagination,
            'nbPage' => $nbPage,
            'currentStep' => 'contributors_step',
            'showVotes' => $showVotes,
        ];
    }

    /**
     * @Route("/projects", name="app_project", options={"i18n" = true})
     *
     * @Template("@CapcoApp/Project/index.html.twig")
     */
    public function indexAction(): Response
    {
        // The projects index page is rendered by Next.js. Symfony keeps the
        // route only to preserve URL generation before handing off.
        return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT);
    }

    /**
     * @Route("/projects/archived", name="app_project_archived", options={"i18n" = true})
     *
     * @Template("@CapcoApp/Project/index.html.twig")
     *
     * @return array<string, mixed>
     */
    public function indexArchivedAction(Request $request)
    {
        $parameters = [];
        $form = $this->createForm(type: ProjectSearchType::class);
        $form->submit(submittedData: $request->query->all());

        if ($form->isValid()) {
            $parameters = $form->getData();
            $parameters['type'] = $parameters['type'] ? $parameters['type']->getId() : null;

            if (isset($parameters['theme'])) {
                $parameters['theme'] = $parameters['theme'] ? $parameters['theme']->getId() : null;
            }
        }

        $parameters['archived'] = 'archived';

        $limit = (int) $this->siteParameterResolver->getValue(key: 'projects.pagination');

        return ['params' => $parameters, 'limit' => $limit];
    }

    /**
     * @Route("/admin/capco/app/project/{projectId}/preview", name="capco_admin_project_preview", options={"i18n" = false})
     *
     * @Entity("project", options={"mapping": {"projectId": "id"}})
     */
    public function previewAction(Request $request, Project $project): Response
    {
        return new RedirectResponse(url: $this->projectUrlResolver->__invoke(project: $project));
    }

    /**
     * @Route("/projects/{projectSlug}/analysis/download", name="app_project_analysis_download", options={"i18n" = false})
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     */
    public function downloadProjectAnalysisAction(Request $request, Project $project)
    {
        if (!$this->authorizationChecker->isGranted(ProjectVoter::EXPORT, $project)) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'error.access_restricted', parameters: [], domain: 'CapcoAppBundle'));
        }

        $isProjectAdmin = $this->getUser()->isOnlyProjectAdmin();

        $filename = ExportAnalysisCSVCommand::getFilename(
            projectSlug: $project->getSlug(),
            isOnlyDecision: false,
            projectAdmin: $isProjectAdmin
        );
        $contentType = 'text/csv';
        $fullPath = $this->exportDir . $filename;

        try {
            $response = $this->file(file: $fullPath, fileName: $filename);
            $response->headers->set(key: 'Content-Type', values: $contentType . '; charset=utf-8');

            return $response;
        } catch (FileNotFoundException) {
            // We create a session for flashBag
            $flashBag = $this->get(id: 'session')->getFlashBag();

            $flashBag->add(
                'danger',
                $this->translator->trans(id: 'project.download.not_yet_generated')
            );

            $referer = $request->headers->get(key: 'referer');
            $homePageUrl = $this->router->generate(name: 'app_homepage');

            return $this->redirect(url: $referer ?? $homePageUrl);
        }
    }

    /**
     * @Route("/projects/{projectSlug}/decisions/download", name="app_project_decisions_download", options={"i18n" = false})
     *
     * @Entity("project", class="CapcoAppBundle:Project", options={"mapping": {"projectSlug": "slug"}})
     */
    public function downloadProjectDecisionAction(Request $request, Project $project)
    {
        if (!$this->authorizationChecker->isGranted(ProjectVoter::EXPORT, $project)) {
            throw new ProjectAccessDeniedException(message: $this->translator->trans(id: 'error.access_restricted', parameters: [], domain: 'CapcoAppBundle'));
        }

        $isProjectAdmin = $this->getUser()->isOnlyProjectAdmin();

        $filename = ExportAnalysisCSVCommand::getFilename(
            projectSlug: $project->getSlug(),
            isOnlyDecision: true,
            projectAdmin: $isProjectAdmin
        );
        $contentType = 'text/csv';

        try {
            $response = $this->file(file: $this->exportDir . $filename, fileName: $filename);
            $response->headers->set(key: 'Content-Type', values: $contentType . '; charset=utf-8');

            return $response;
        } catch (FileNotFoundException) {
            // We create a session for flashBag
            $flashBag = $this->get(id: 'session')->getFlashBag();

            $flashBag->add(
                'danger',
                $this->translator->trans(id: 'project.download.not_yet_generated')
            );

            $referer = $request->headers->get(key: 'referer');
            $homePageUrl = $this->router->generate(name: 'app_homepage');

            return $this->redirect(url: $referer ?? $homePageUrl);
        }
    }
}
