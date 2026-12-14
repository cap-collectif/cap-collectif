<?php

namespace Capco\UserBundle\Controller;

use Capco\AppBundle\Search\UserSearch;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\UserBundle\Entity\UserType;
use Capco\UserBundle\Form\Type\MemberSearchType;
use Capco\UserBundle\Repository\UserTypeRepository;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;

class MembersController extends Controller
{
    public function __construct(
        private readonly UserTypeRepository $userTypeRepository,
        private readonly UserSearch $userSearch
    ) {}

    /**
     * @Route("/members/{page}", name="app_members", requirements={"page" = "\d+"}, defaults={"page" = 1, "_feature_flags" = "members_list"})
     * @Route("/members/{userType}/{page}", name="app_members_type", requirements={"page" = "\d+"}, defaults={"page" = 1, "_feature_flags" = "members_list"} )
     * @Route("/members/{userType}/{sort}/{page}", name="app_members_type_sorted", requirements={"page" = "\d+"}, defaults={"page" = 1, "userType" = null, "_feature_flags" = "members_list"} )
     *
     * @Template("@CapcoUser/Members/index.html.twig")
     *
     * @param null|mixed $userType
     * @param null|mixed $sort
     */
    public function indexAction(Request $request, mixed $page, $userType = null, $sort = null)
    {
        $currentUrl = $this->generateUrl(route: 'app_members');

        $form = $this->createForm(type: MemberSearchType::class, data: null, options: [
            'action' => $currentUrl,
            'method' => 'POST',
        ]);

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
                    url: $this->generateUrl(route: 'app_members_type_sorted', parameters: [
                        'userType' => $data['userType']
                            ? $data['userType']->getSlug()
                            : UserType::FILTER_ALL,
                        'sort' => $data['sort'],
                    ])
                );
            }
        } else {
            $form->setData(modelData: [
                'userType' => $this->userTypeRepository->findOneBySlug(slug: $userType),
                'sort' => $sort,
            ]);
        }

        $pagination = $this->get(id: SiteParameterResolver::class)->getValue('members.pagination.size');

        $sort ??= 'activity';
        $userType = $this->userTypeRepository->findOneBySlug(slug: $userType);
        $members = $this->userSearch->getRegisteredUsers(pagination: $pagination, page: $page, sort: $sort, type: $userType);

        // Avoid division by 0 in nbPage calculation
        $nbPage = 1;
        if (null !== $pagination && 0 !== $pagination) {
            $nbPage = ceil(num: $members['totalCount'] / $pagination);
        }

        return [
            'members' => $members['results'],
            'page' => $page,
            'nbPage' => $nbPage,
            'form' => $form->createView(),
        ];
    }
}
