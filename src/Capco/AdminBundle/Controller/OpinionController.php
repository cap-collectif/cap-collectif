<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionAppendix;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Doctrine\Common\Collections\ArrayCollection;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OpinionController extends AbstractSonataCrudController
{
    public function listAction(Request $request): Response
    {
        if (false === $this->admin->isGranted(name: 'LIST')) {
            throw $this->createAccessDeniedException();
        }
        $this->admin->checkAccess(action: 'list');

        $preResponse = $this->preList(request: $request);
        if (null !== $preResponse) {
            return $preResponse;
        }

        if ($listMode = RequestParameter::get(request: $request, key: '_list_mode')) {
            $this->admin->setListMode(mode: $listMode);
        }

        $datagrid = $this->admin->getDatagrid();
        $formView = $datagrid->getForm()->createView();

        // set the theme for the current Admin Form
        $twig = $this->get(id: 'twig');

        $twig->getRuntime(FormRenderer::class)->setTheme($formView, $this->admin->getFilterTheme());

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/Opinion/list.html.twig',
            parameters: [
                'action' => 'list',
                'form' => $formView,
                'datagrid' => $datagrid,
                'csrf_token' => $this->getCsrfToken(intention: 'sonata.batch'),
                'consultations' => $this->getConsultations(),
                'export_formats' => $this->has(id: 'sonata.admin.admin_exporter')
                    ? $this->get(id: 'sonata.admin.admin_exporter')->getAvailableFormats($this->admin)
                    : $this->admin->getExportFormats(),
            ],
            response: null
        );
    }

    public function createAction(Request $request): Response
    {
        // the key used to lookup the template
        $templateKey = 'edit';

        if (false === $this->admin->isGranted(name: 'CREATE')) {
            throw $this->createAccessDeniedException();
        }

        $object = $this->admin->getNewInstance();

        $opinionType = null;

        $opinionTypeId = RequestParameter::get(request: $request, key: 'opinion_type');
        if ($opinionTypeId) {
            $opinionType = $this->get(id: OpinionTypeRepository::class)->find($opinionTypeId);
            if ($opinionType) {
                $object->setOpinionType($opinionType);
                $object = $this->updateAppendicesForOpinion(opinion: $object);
            }
        }

        if (!$opinionType) {
            return new RedirectResponse(url: $this->admin->generateUrl(name: 'list'));
        }

        $this->admin->setSubject(subject: $object);

        $preResponse = $this->preCreate(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        /** @var Form $form */
        $form = $this->admin->getForm();
        $form->setData(modelData: $object);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if (
                $isFormValid
                && (!$this->isInPreviewMode(request: $request) || $this->isPreviewApproved(request: $request))
            ) {
                if (false === $this->admin->isGranted(name: 'CREATE', object: $object)) {
                    throw $this->createAccessDeniedException();
                }

                try {
                    $object = $this->admin->create(object: $object);

                    if ($this->isXmlHttpRequest(request: $request)) {
                        return $this->renderJson(
                            data: [
                                'result' => 'ok',
                                'objectId' => $this->admin->getNormalizedIdentifier(model: $object),
                            ],
                            status: 200,
                            headers: []
                        );
                    }

                    $this->addFlash(
                        type: 'sonata_flash_success',
                        message: $this->admin
                            ->getTranslator()
                            ->trans(
                                id: 'success.creation.flash',
                                parameters: ['name' => $this->escapeHtml(s: $this->admin->toString(object: $object))],
                                domain: 'CapcoAppBundle'
                            )
                    );

                    // redirect to edit mode
                    return $this->redirectTo(request: $request, object: $object);
                } catch (ModelManagerException $e) {
                    $this->handleModelManagerException(exception: $e);

                    $isFormValid = false;
                }
            }

            // show an error message if the form failed validation
            if (!$isFormValid) {
                if (!$this->isXmlHttpRequest(request: $request)) {
                    $this->addFlash(
                        type: 'sonata_flash_error',
                        message: $this->admin
                            ->getTranslator()
                            ->trans(
                                id: 'error.creation.flash',
                                parameters: ['name' => $this->escapeHtml(s: $this->admin->toString(object: $object))],
                                domain: 'CapcoAppBundle'
                            )
                    );
                }
            } elseif ($this->isPreviewRequested(request: $request)) {
                // pick the preview template if the form was valid and preview was requested
                $templateKey = 'preview';
                $this->admin->getShow();
            }
        }

        $view = $form->createView();

        // set the theme for the current Admin Form
        $twig = $this->get(id: 'twig');

        $twig->getRuntime(FormRenderer::class)->setTheme($view, $this->admin->getFormTheme());

        return $this->renderWithExtraParams(
            view: "@CapcoAdmin/Opinion/{$templateKey}.html.twig",
            parameters: [
                'action' => 'create',
                'form' => $view,
                'object' => $object,
                'consultations' => $this->getConsultations(),
            ],
            response: null
        );
    }

    public function editAction(Request $request): Response
    {
        // the key used to lookup the template
        $templateKey = 'edit';

        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (\is_object(value: $object) && !$object->canDisplay($this->getUser())) {
            throw new ProjectAccessDeniedException();
        }
        if (!$object) {
            throw new NotFoundHttpException(message: sprintf('unable to find the object with id : %s', $id));
        }

        if (false === $this->admin->isGranted(name: 'EDIT', object: $object)) {
            throw $this->createAccessDeniedException();
        }

        $preResponse = $this->preEdit(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $object = $this->updateAppendicesForOpinion(opinion: $object);

        $this->admin->setSubject(subject: $object);

        /** @var Form $form */
        $form = $this->admin->getForm();
        $form->setData(modelData: $object);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if (
                $isFormValid
                && (!$this->isInPreviewMode(request: $request) || $this->isPreviewApproved(request: $request))
            ) {
                try {
                    $object = $this->admin->update(object: $object);

                    if ($this->isXmlHttpRequest(request: $request)) {
                        return $this->renderJson(
                            data: [
                                'result' => 'ok',
                                'objectId' => $this->admin->getNormalizedIdentifier(model: $object),
                                'objectName' => $this->escapeHtml(s: $this->admin->toString(object: $object)),
                            ],
                            status: 200,
                            headers: []
                        );
                    }

                    $this->addFlash(
                        type: 'sonata_flash_success',
                        message: $this->admin
                            ->getTranslator()
                            ->trans(
                                id: 'success.edition.flash',
                                parameters: ['%name%' => $this->escapeHtml(s: $this->admin->toString(object: $object))],
                                domain: 'CapcoAppBundle'
                            )
                    );

                    // redirect to edit mode
                    return $this->redirectTo(request: $request, object: $object);
                } catch (ModelManagerException $e) {
                    $this->handleModelManagerException(exception: $e);

                    $isFormValid = false;
                } catch (LockException) {
                    $this->addFlash(
                        type: 'sonata_flash_error',
                        message: $this->admin->getTranslator()->trans(
                            id: 'flash_lock_error',
                            parameters: [
                                '%name%' => $this->escapeHtml(s: $this->admin->toString(object: $object)),
                                '%link_start%' => '<a href="'
                                    . $this->admin->generateObjectUrl(name: 'edit', object: $object)
                                    . '">',
                                '%link_end%' => '</a>',
                            ],
                            domain: 'CapcoAppBundle'
                        )
                    );
                }
            }

            // show an error message if the form failed validation
            if (!$isFormValid) {
                if (!$this->isXmlHttpRequest(request: $request)) {
                    $this->addFlash(
                        type: 'sonata_flash_error',
                        message: $this->trans(
                            id: 'error.edition.flash',
                            parameters: ['%name%' => $this->escapeHtml(s: $this->admin->toString(object: $object))],
                            domain: 'CapcoAppBundle'
                        )
                    );
                }
            } elseif ($this->isPreviewRequested(request: $request)) {
                // enable the preview template if the form was valid and preview was requested
                $templateKey = 'preview';
                $this->admin->getShow();
            }
        }

        $view = $form->createView();

        // set the theme for the current Admin Form
        $twig = $this->get(id: 'twig');

        $twig->getRuntime(FormRenderer::class)->setTheme($view, $this->admin->getFormTheme());

        return $this->renderWithExtraParams(
            view: "@CapcoAdmin/Opinion/{$templateKey}.html.twig",
            parameters: [
                'action' => 'edit',
                'form' => $view,
                'object' => $object,
                'consultations' => $this->getConsultations(),
            ],
            response: null
        );
    }

    public function deleteAction(?Request $request = null): Response
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw new NotFoundHttpException(message: sprintf('unable to find the object with id : %s', $id));
        }

        if (!$object->canDisplay($this->getUser())) {
            throw new ProjectAccessDeniedException();
        }

        if (false === $this->admin->isGranted(name: 'DELETE', object: $object)) {
            throw $this->createAccessDeniedException();
        }

        $preResponse = $this->preDelete(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        if ('DELETE' === $request->getMethod()) {
            // check the csrf token
            $this->validateCsrfToken(request: $request, intention: 'sonata.delete');
            $objectName = $this->admin->toString(object: $object);

            try {
                $this->admin->delete(object: $object);
                if ($this->isXmlHttpRequest(request: $request)) {
                    return $this->renderJson(data: ['result' => 'ok'], status: 200, headers: []);
                }

                $this->addFlash(
                    type: 'sonata_flash_success',
                    message: $this->trans(
                        id: 'success.delete.flash',
                        parameters: ['%name%' => $this->escapeHtml(s: $objectName)],
                        domain: 'CapcoAppBundle'
                    )
                );
            } catch (ModelManagerException $e) {
                $this->handleModelManagerException(exception: $e);

                if ($this->isXmlHttpRequest(request: $request)) {
                    return $this->renderJson(data: ['result' => 'error'], status: 200, headers: []);
                }

                $this->addFlash(
                    type: 'sonata_flash_error',
                    message: $this->trans(
                        id: 'error.delete.flash',
                        parameters: ['%name%' => $this->escapeHtml(s: $objectName)],
                        domain: 'CapcoAppBundle'
                    )
                );
            }

            return $this->redirectTo(request: $request, object: $object);
        }

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/Opinion/delete.html.twig',
            parameters: [
                'object' => $object,
                'action' => 'delete',
                'csrf_token' => $this->getCsrfToken(intention: 'sonata.delete'),
                'consultations' => $this->getConsultations(),
            ],
            response: null
        );
    }

    public function getConsultations()
    {
        $rootOpinionTypes = $this->get(id: OpinionTypeRepository::class)
            ->createQueryBuilder('ot')
            ->select('ot', 'c')
            ->leftJoin('ot.consultation', 'c')
            ->andWhere('ot.consultation is not null')
            ->andWhere('ot.parent is null')
            ->orderBy('c.id', 'asc')
            ->getQuery()
            ->getArrayResult()
        ;
        $otRepo = $this->get(id: OpinionTypeRepository::class);
        $consultations = [];

        foreach ($rootOpinionTypes as $root) {
            $ct = $root['consultation']['title'];
            $root['__children'] = $otRepo->childrenHierarchy($otRepo->find($root['id']));
            if (isset($consultations[$ct]) && \is_array(value: $consultations[$ct])) {
                $consultations[$ct][] = $root;
            } else {
                $consultations[$ct] = [$root];
            }
        }

        return $consultations;
    }

    public function updateAppendicesForOpinion(Opinion $opinion)
    {
        $appendixTypes = $this->get(id: 'doctrine')
            ->getManager()
            ->getRepository('CapcoAppBundle:OpinionTypeAppendixType')
            ->findBy(['opinionType' => $opinion->getOpinionType()], ['position' => 'ASC'])
        ;
        $newAppendices = new ArrayCollection();
        $currentAppendices = $opinion->getAppendices();
        foreach ($appendixTypes as $otat) {
            $found = false;
            foreach ($currentAppendices as $capp) {
                if ($capp->getAppendixType() === $otat->getAppendixType()) {
                    $found = true;
                    $newAppendices->add(element: $capp);

                    break;
                }
            }
            if (!$found) {
                $app = new OpinionAppendix();
                $app->setAppendixType(appendixType: $otat->getAppendixType());
                $app->setOpinion(opinion: $opinion);
                $newAppendices->add(element: $app);
            }
        }
        $opinion->setAppendices(appendices: new ArrayCollection());
        foreach ($newAppendices as $app) {
            $opinion->addAppendice(appendix: $app);
        }

        return $opinion;
    }
}
