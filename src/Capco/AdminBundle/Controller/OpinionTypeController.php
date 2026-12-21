<?php

namespace Capco\AdminBundle\Controller;

use Capco\AdminBundle\Controller\CRUDController as Controller;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class OpinionTypeController extends Controller
{
    public function __construct(
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
        private readonly OpinionTypeRepository $opinionTypeRepository
    ) {
        parent::__construct(breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    public function createAction(Request $request): Response
    {
        $viewer = $this->getUser();
        if ($viewer->isOnlyUser() && null === $viewer->getOrganization()) {
            throw $this->createAccessDeniedException();
        }

        return parent::createAction(request: $request);
    }

    public function editAction(Request $request): Response
    {
        $opinionTypeId = RequestParameter::get(request: $request, key: 'id');
        $opinionType = $this->opinionTypeRepository->find(id: $opinionTypeId);
        $consultation = $opinionType->getConsultation();

        $organization = $this->getUser()->getOrganization();

        if (!$organization) {
            return parent::editAction(request: $request);
        }

        if ($consultation->getOwner() !== $organization) {
            throw $this->createAccessDeniedException();
        }

        return parent::editAction(request: $request);
    }

    protected function redirectTo(Request $request, object $object): RedirectResponse
    {
        $url = false;
        $locale = $request->getLocale();

        $consultationId = $object->getConsultation()
            ? $object->getConsultation()->getId()
            : RequestParameter::get(request: $request, key: 'consultation_id');

        if (null !== RequestParameter::get(request: $request, key: 'btn_update_and_list')) {
            $url = $this->generateUrl(route: 'admin_capco_app_consultation_edit', parameters: [
                'id' => $consultationId,
                '_locale' => $locale,
            ]);
        }
        if (null !== RequestParameter::get(request: $request, key: 'btn_create_and_list')) {
            $url = $this->generateUrl(route: 'admin_capco_app_consultation_edit', parameters: [
                'id' => $consultationId,
                '_locale' => $locale,
            ]);
        }

        if (null !== RequestParameter::get(request: $request, key: 'btn_create_and_create')) {
            $params = [];
            if ($this->admin->hasActiveSubClass()) {
                $params['subclass'] = RequestParameter::get(request: $request, key: 'subclass');
            }
            $url = $this->admin->generateUrl(name: 'create', parameters: $params);
        }

        if ('DELETE' === $request->getMethod()) {
            $consultationId = RequestParameter::get(request: $request, key: 'consultation_id');
            $url = $this->generateUrl(route: 'admin_capco_app_consultation_edit', parameters: [
                'id' => $consultationId,
                '_locale' => $locale,
            ]);
        }

        if (!$url) {
            $url = $this->admin->generateObjectUrl(name: 'edit', object: $object);
        }

        return new RedirectResponse(url: $url);
    }
}
