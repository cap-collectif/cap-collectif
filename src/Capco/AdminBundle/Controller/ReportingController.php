<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Resolver\UrlResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

final class ReportingController extends AbstractController
{
    /**
     * Keeps the links in reporting emails sent before the Admin Next migration working.
     *
     * @Route("/admin/capco/app/reporting/{id}/show", name="admin_capco_app_reporting_show", methods={"GET"}, requirements={"id"="\d+"})
     */
    public function showAction(string $id, UrlResolver $urlResolver): RedirectResponse
    {
        return $this->redirect(url: $urlResolver->getReportedUrl(reportingId: $id));
    }
}
