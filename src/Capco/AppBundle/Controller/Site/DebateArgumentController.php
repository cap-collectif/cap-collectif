<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Debate\DebateAnonymousArgument;
use Capco\AppBundle\GraphQL\Resolver\Debate\DebateUrlResolver;
use Capco\AppBundle\Repository\Debate\DebateAnonymousArgumentRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class DebateArgumentController extends AbstractController
{
    public function __construct(
        private readonly DebateUrlResolver $debateUrlResolver
    ) {}

    /**
     * @Route("/publishDebateArgument", name="capco_app_debate_publish_argument", options={"i18n" = false})
     */
    public function publishArgument(
        EntityManagerInterface $entityManager,
        DebateAnonymousArgumentRepository $repository,
        Indexer $indexer,
        LoggerInterface $logger,
        Request $request,
        SessionInterface $session,
        TranslatorInterface $translator
    ): RedirectResponse {
        $token = RequestParameter::get(request: $request, key: 'token') ?? '';

        /** @var DebateAnonymousArgument $argument */
        $argument = $repository->findOneByToken($token);
        if (null === $argument) {
            $logger->info(message: "invalid token {$token} used to publish argument");
            $this->addFlash(type: 'danger', message: $translator->trans(id: 'invalid-token', parameters: [], domain: 'CapcoAppBundle'));

            return $this->redirectToRoute(route: 'app_homepage');
        }

        if ($argument->isPublished()) {
            $this->addFlash(
                type: 'danger',
                message: $translator->trans(id: 'argument.published.already', parameters: [], domain: 'CapcoAppBundle')
            );

            return $this->redirectToDebate(argument: $argument);
        }

        if (
            !$argument
                ->getDebate()
                ->getStep()
                ->isOpen()
        ) {
            $this->addFlash(type: 'danger', message: $translator->trans(id: 'closed', parameters: [], domain: 'CapcoAppBundle'));

            return $this->redirectToDebate(argument: $argument);
        }

        $argument->setPublishedAt(publishedAt: new \DateTime());
        $entityManager->flush();
        $indexer->index(entityFQN: ClassUtils::getclass(object: $argument), identifier: $argument->getId());
        $indexer->finishBulk();
        $this->addFlash(
            type: 'success',
            message: $translator->trans(id: 'argument.published.confirmation', parameters: [], domain: 'CapcoAppBundle')
        );

        // we check an attribute in session to create it, to avoid cache on queries after the redirect.
        $session->get(name: 'nothing');

        return $this->redirectToDebate(argument: $argument);
    }

    private function redirectToDebate(DebateAnonymousArgument $argument): RedirectResponse
    {
        return $this->redirect(url: $this->debateUrlResolver->__invoke(debate: $argument->getDebate()));
    }
}
