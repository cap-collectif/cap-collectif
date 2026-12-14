<?php

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\AppBundle\GraphQL\Resolver\User\UserUrlResolver;
use Capco\AppBundle\GraphQL\Resolver\UserIsGrantedResolver;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\RouterInterface;

class SiradelController extends AbstractController
{
    use ResolverTrait;

    public function __construct(
        private readonly UserUrlResolver $urlResolver,
        private readonly UserIsGrantedResolver $isGrantedResolver,
        private readonly RouterInterface $router,
        private readonly UserRepository $userRepository
    ) {}

    /**
     * @Route("/webcomponenturls", name="web_component_urls", options={"i18n" = false})
     */
    public function getWebComponentUrls(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        try {
            $this->preventNullableViewer(viewer: $user);
        } catch (\Exception) {
            return $this->json(data: ['error' => 'not connected user'], status: 403);
        }

        $profileUrl = $this->urlResolver->__invoke(user: $user);
        $analysisUrl = null;
        $adminUrl = $this->router->generate(
            name: 'app_homepage',
            parameters: [],
            referenceType: RouterInterface::ABSOLUTE_URL
        ) . 'admin-next/projects';
        if ($this->userRepository->isAssignedUsersOnProposal(user: $user)) {
            $analysisUrl = $this->router->generate(
                name: 'user_evaluations',
                parameters: [],
                referenceType: RouterInterface::ABSOLUTE_URL
            );
        }

        $urls = [
            [
                'url' => $profileUrl,
                'labelFr' => 'Mon profil',
                'labelEn' => 'My profile',
            ],
        ];
        if ($user && $user->isAdmin() || $user->isProjectAdmin()) {
            $urls[] = [
                'url' => $adminUrl,
                'labelFr' => 'Administration',
                'labelEn' => 'Administration',
            ];
        }
        if ($user && $analysisUrl) {
            $urls[] = [
                'url' => $analysisUrl,
                'labelFr' => 'Mes analyses',
                'labelEn' => 'My analyses',
            ];
        }

        return $this->json(
            data: [
                'urls' => $urls,
            ],
            status: 201
        );
    }
}
