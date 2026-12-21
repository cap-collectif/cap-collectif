<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Security\Exception\ProjectAccessDeniedException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CommentController extends CRUDController
{
    // same as Sonata\AdminBundle\Controller\CRUDController:deleteAction
    // But we check if we are super admin or author
    public function deleteAction(Request $request): Response
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);
        $viewer = $this->getUser();

        if (!$object) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id: %s', $id));
        }
        if (!$this->isViewerAdminAuthor(object: $object, viewer: $viewer) && !$viewer->isSuperAdmin()) {
            throw new ProjectAccessDeniedException();
        }

        $this->checkParentChildAssociation(request: $request, object: $object);
        $this->admin->checkAccess(action: 'delete', object: $object);

        $preResponse = $this->preDelete(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        if ('DELETE' == $request->getMethod()) {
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
                        parameters: ['name' => $this->escapeHtml(s: $objectName)],
                        domain: 'SonataAdminBundle'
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
                        parameters: ['name' => $this->escapeHtml(s: $objectName)],
                        domain: 'SonataAdminBundle'
                    )
                );
            }

            return $this->redirectTo(request: $request, object: $object);
        }

        $template = $this->admin->getTemplateRegistry()->getTemplate(name: 'delete');

        return $this->renderWithExtraParams(
            view: $template,
            parameters: [
                'object' => $object,
                'action' => 'delete',
                'csrf_token' => $this->getCsrfToken(intention: 'sonata.delete'),
            ],
            response: null
        );
    }

    private function isViewerAdminAuthor($object, $viewer): bool
    {
        return $viewer instanceof User && $viewer->isAdmin() && $object->getAuthor() === $viewer;
    }
}
