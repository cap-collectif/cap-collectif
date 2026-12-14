<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Post;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\Theme;
use Capco\AppBundle\Form\PostSearchType;
use Capco\AppBundle\Repository\PostRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\ThemeTranslationRepository;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

class BlogController extends Controller
{
    /**
     * @Route("/blog/{page}", name="app_blog", requirements={"page" = "\d+"}, defaults={"_feature_flags" = "blog", "page" = 1} )
     * @Route("/blog/filter/{theme}/{page}", name="app_blog_search_theme", requirements={"page" = "\d+"}, defaults={"page" = 1, "theme" = "all", "_feature_flags" = "blog"} )
     * @Route("/blog/filter/{theme}/{project}/{page}", name="app_blog_search_project", requirements={"page" = "\d+"}, defaults={"page" = 1, "theme" = "all", "project" = "all", "_feature_flags" = "blog"} )
     *
     * @Template("@CapcoApp/Blog/index.html.twig")
     *
     * @param null|mixed $theme
     * @param null|mixed $project
     *
     * @return array|RedirectResponse|Response
     */
    public function indexAction(Request $request, mixed $page, $theme = null, $project = null)
    {
        if ('GET' === $request->getMethod() && preg_match(pattern: '#^/(?:(?:en|fr|es|de|nl|sv|eu|oc|ur)/)?blog/?$#', subject: $request->getPathInfo())) {
            // The blog landing page is rendered by Next.js. Symfony keeps the
            // route only to preserve URL generation before handing off.
            return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT);
        }

        $currentUrl = $this->generateUrl(route: 'app_blog');

        $form = $this->createForm(type: PostSearchType::class, data: null, options: [
            'action' => $currentUrl,
            'method' => 'POST',
        ]);

        $themeObject = null;
        $projectObject = null;

        if ('POST' === $request->getMethod()) {
            $form->handleRequest(request: $request);

            if (!$form->isSubmitted()) {
                // POST verb but form not submitted is not suitable case. Might be a hack attempt.
                throw new BadRequestHttpException(message: 'Bad Request');
            }

            if ($form->isValid()) {
                // redirect to the results page (avoids reload alerts)
                $data = $form->getData();

                return $this->redirect(
                    url: $this->generateUrl(route: 'app_blog_search_project', parameters: [
                        'theme' => isset($data['theme'])
                            ? $data['theme']->translate()->getSlug()
                            : Theme::FILTER_ALL,
                        'project' => $data['project']
                            ? $data['project']->getSlug()
                            : Project::FILTER_ALL,
                    ])
                );
            }
        } else {
            $themeObject = $theme
                ? $this->get(id: ThemeTranslationRepository::class)->findOneBySlug($theme)?->getTranslatable()
                : null;
            $projectObject = $this->get(id: ProjectRepository::class)->findOneBySlug($project);
            $form->setData(modelData: [
                'theme' => $theme ? $themeObject : null,
                'project' => $projectObject,
            ]);
        }

        $pagination = $this->get(id: SiteParameterResolver::class)->getValue('blog.pagination.size');

        $posts = $this->get(id: PostRepository::class)->getSearchResults(
            $pagination,
            $page,
            $themeObject ? $themeObject->getSlug() : Theme::FILTER_ALL,
            $projectObject ? $projectObject->getSlug() : Project::FILTER_ALL,
            true,
            $this->getUser()
        );

        // Avoid division by 0 in nbPage calculation
        $nbPage = 1;
        if (null !== $pagination && 0 !== $pagination) {
            $nbPage = ceil(num: \count(value: $posts) / $pagination);
        }

        return [
            'posts' => $posts,
            'page' => $page,
            'locale' => $request->getLocale(),
            'theme' => $theme,
            'nbPage' => $nbPage,
            'form' => $form->createView(),
        ];
    }

    /**
     * @Route("/blog/{slug}", name="app_blog_show", defaults={"_feature_flags" = "blog"} )
     *
     * @Template("@CapcoApp/Blog/show.html.twig")
     */
    public function showAction(Request $request, string $slug)
    {
        /** @var Post $post */
        $post = $this->get(id: PostRepository::class)->getPublishedBySlug($slug);

        if (!$post) {
            throw new NotFoundHttpException(message: 'Could not find a published article for this slug.');
        }

        $viewer = $this->getUser();

        return ['post' => $post, 'viewerDidAuthor' => $viewer && $post->isAuthor(author: $viewer)];
    }
}
