<?php

namespace Capco\AdminBundle\Controller;

use Capco\AdminBundle\Resolver\RecentContributionsResolver;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\AppBundle\Utils\RequestParameter;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class RecentContributionsController extends Controller
{
    /**
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/contributions", name="capco_admin_contributions_index")
     *
     * @Template("@CapcoAdmin/RecentContributions/index.html.twig")
     *
     * @return array<string, mixed>
     */
    public function indexAction()
    {
        $resolver = $this->get(id: RecentContributionsResolver::class);
        $contributions = $resolver->getRecentContributions();

        return [
            'contributions' => $contributions,
            'recentContributions' => true,
            'base_template' => '@CapcoAdmin/standard_layout.html.twig',
            'admin_pool' => $this->get(id: 'sonata.admin.pool'),
        ];
    }

    /**
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/contributions/{type}/{id}", name="capco_admin_contributions_show")
     *
     * @Template("@CapcoAdmin/RecentContributions/show.html.twig")
     *
     * @return array<string, mixed>
     */
    public function showAction(mixed $type, mixed $id)
    {
        $resolver = $this->get(id: RecentContributionsResolver::class);

        $contribution = $resolver->getContributionByTypeAndId($type, $id);

        if (!$contribution) {
            throw $this->createNotFoundException(message: 'Contribution not found');
        }

        return [
            'contribution' => $contribution,
            'recentContributions' => true,
            'base_template' => '@CapcoAdmin/standard_layout.html.twig',
            'admin_pool' => $this->get(id: 'sonata.admin.pool'),
        ];
    }

    /**
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/contributions/{type}/{id}/validate", name="capco_admin_contributions_validate")
     */
    public function validateAction(mixed $type, mixed $id)
    {
        $resolver = $this->get(id: RecentContributionsResolver::class);
        $em = $this->get(id: 'doctrine')->getManager();
        $contribution = $resolver->getEntityByTypeAndId($type, $id);

        if (!$contribution) {
            throw $this->createNotFoundException(message: 'Contribution not found');
        }

        $em->flush();

        $this->addFlash(
            type: 'sonata_flash_success',
            message: $this->get(id: 'translator')->trans('admin.global.validate', [], 'CapcoAppBundle')
        );

        return $this->redirectToRoute(route: 'capco_admin_contributions_index');
    }

    /**
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/contributions/{type}/{id}/unpublish", name="capco_admin_contributions_unpublish")
     */
    public function unpublishAction(Request $request, mixed $type, mixed $id)
    {
        $resolver = $this->get(id: RecentContributionsResolver::class);
        $em = $this->get(id: 'doctrine')->getManager();
        $contribution = $resolver->getEntityByTypeAndId($type, $id);

        if (!$contribution) {
            throw $this->createNotFoundException(message: 'Contribution not found');
        }

        if ('POST' === $request->getMethod()) {
            $motives = RequestParameter::get(request: $request, key: 'motives');
            $contribution->setTrashedStatus(Trashable::STATUS_INVISIBLE);
            $contribution->setTrashedReason($motives);
            $em->flush();
            $this->get(id: ContributionNotifier::class)->onModeration($contribution);

            $this->addFlash(
                type: 'sonata_flash_success',
                message: $this->get(id: 'translator')->trans('admin.global.unpublish', [], 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'capco_admin_contributions_index');
        }

        return $this->render(
            view: '@CapcoAdmin/RecentContributions/confirm.html.twig',
            parameters: [
                'type' => $type,
                'id' => $id,
                'del_action' => 'unpublish',
                'base_template' => '@CapcoAdmin/standard_layout.html.twig',
                'admin_pool' => $this->get(id: 'sonata.admin.pool'),
            ],
            response: null
        );
    }

    /**
     * @Security("is_granted('ROLE_ADMIN')")
     *
     * @Route("/admin/contributions/{type}/{id}/trash", name="capco_admin_contributions_trash")
     */
    public function trashAction(Request $request, mixed $type, mixed $id)
    {
        $resolver = $this->get(id: RecentContributionsResolver::class);
        $em = $this->get(id: 'doctrine')->getManager();
        $contribution = $resolver->getEntityByTypeAndId($type, $id);

        if (!$contribution) {
            throw $this->createNotFoundException(message: 'Contribution not found');
        }

        if ('POST' === $request->getMethod()) {
            $motives = RequestParameter::get(request: $request, key: 'motives');
            $contribution->setTrashedStatus(Trashable::STATUS_VISIBLE);
            $contribution->setTrashedReason($motives);
            $em->flush();
            $this->get(id: ContributionNotifier::class)->onModeration($contribution);

            $this->addFlash(
                type: 'sonata_flash_success',
                message: $this->get(id: 'translator')->trans('admin.global.trash', [], 'CapcoAppBundle')
            );

            return $this->redirectToRoute(route: 'capco_admin_contributions_index');
        }

        return $this->render(
            view: '@CapcoAdmin/RecentContributions/confirm.html.twig',
            parameters: [
                'type' => $type,
                'id' => $id,
                'del_action' => 'trash',
                'base_template' => '@CapcoAdmin/standard_layout.html.twig',
                'admin_pool' => $this->get(id: 'sonata.admin.pool'),
            ],
            response: null
        );
    }
}
