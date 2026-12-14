<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class WidgetController extends Controller
{
    public function __construct(
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @Route("/widget_debate/{debateId}", name="widget_debate", options={"i18n" = false})
     */
    public function widgetDebateAction(Request $request, string $debateId)
    {
        $viewer = $this->getUser();
        $debate = $this->globalIdResolver->resolve(uuidOrGlobalId: $debateId, userOrAnon: $viewer);

        if (
            !$debate
            || !($debate instanceof Debate)
            || !$debate->getStep()
            || !$debate->getProject()
        ) {
            throw $this->createNotFoundException();
        }

        $step = $debate->getStep();
        $project = $debate->getProject();

        if (!$project->viewerCanSee(viewer: $viewer)) {
            return $this->render(view: '@CapcoApp/Widget/widget_403.html.twig');
        }

        $widgetBackground = $request->query->get(key: 'background');
        $widgetAuthenticationEnabled = $request->query->getBoolean(key: 'authEnabled') || false;
        $destination = $request->query->get(key: 'destination') ?? 'unknown';

        return $this->render(view: '@CapcoApp/Widget/widget_debate.html.twig', parameters: [
            'debateId' => $debateId,
            'step' => $step,
            'project' => $project,
            'widgetBackground' => $widgetBackground,
            'widgetAuthEnabled' => $widgetAuthenticationEnabled,
            'widgetLocation' => $destination,
        ]);
    }
}
