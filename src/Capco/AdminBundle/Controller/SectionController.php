<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Repository\SectionRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Capco\AppBundle\Utils\RequestParameter;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class SectionController extends PositionableController
{
    public function __construct(
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
        private readonly SectionResolver $sectionResolver
    ) {
        parent::__construct(resolverName: SectionResolver::class, breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    /**
     * @return bool|string
     */
    public function batchActionDeleteIsRelevant(array $selectedIds, mixed $allEntitiesSelected)
    {
        foreach ($selectedIds as $id) {
            $item = $this->container->get(SectionRepository::class)->find($id);
            if (!$item->isCustom()) {
                return 'admin.action.section.batch_delete.denied';
            }
        }

        return true;
    }

    /**
     * Delete action.
     *
     * @throws NotFoundHttpException If the object does not exist
     * @throws AccessDeniedException If access is not granted
     */
    public function deleteAction(Request $request): Response
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object->isCustom()) {
            throw $this->createAccessDeniedException();
        }

        return parent::deleteAction(request: $request);
    }

    /**
     * Edit action.
     *
     * @throws NotFoundHttpException If the object does not exist
     * @throws AccessDeniedException If access is not granted
     */
    public function editAction(Request $request): Response
    {
        // NEXT_MAJOR: Remove the unused $id parameter
        if (isset(\func_get_args()[0])) {
            @trigger_error(
                message: sprintf(
                    'Support for the "id" route param as argument 1 at `%s()` is deprecated since'
                        . ' sonata-project/admin-bundle 3.62 and will be removed in 4.0,'
                        . ' use `AdminInterface::getIdParameter()` instead.',
                    __METHOD__
                ),
                error_level: \E_USER_DEPRECATED
            );
        }

        // the key used to lookup the template
        $templateKey = 'edit';

        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());

        /**
         * @var Section $existingObject
         */
        $existingObject = $this->admin->getObject(id: $id);

        if (!$existingObject) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id: %s', $id));
        }

        if ('projects' === $existingObject->getType()) {
            return $this->renderWithExtraParams(
                view: '@CapcoAdmin/Section/edit_projects.html.twig',
                parameters: [
                    'action' => 'edit',
                    'object' => $existingObject,
                ]
            );
        }
        if ('projectsMap' === $existingObject->getType()) {
            return $this->renderWithExtraParams(
                view: '@CapcoAdmin/Section/edit_projects_map.html.twig',
                parameters: [
                    'action' => 'edit',
                    'object' => $existingObject,
                ]
            );
        }
        if ('carrousel' === $existingObject->getType()) {
            return $this->redirect(
                url: '/admin-next/section/carrousel/' . GlobalId::toGlobalId(type: 'Section', id: $existingObject->getId()),
                status: 301
            );
        }

        if ('carrouselHighlighted' === $existingObject->getType()) {
            return $this->redirect(
                url: '/admin-next/section/carrousel-highlighted/' . GlobalId::toGlobalId(type: 'Section', id: $existingObject->getId()),
                status: 301
            );
        }

        $this->checkParentChildAssociation(request: $request, object: $existingObject);

        $this->admin->checkAccess(action: 'edit', object: $existingObject);

        $preResponse = $this->preEdit(request: $request, object: $existingObject);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $this->admin->setSubject(subject: $existingObject);
        $objectId = $this->admin->getNormalizedIdentifier(model: $existingObject);

        $form = $this->admin->getForm();
        $form->getName();

        $form->setData(modelData: $existingObject);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if (
                $isFormValid
                && (!$this->isInPreviewMode(request: $request) || $this->isPreviewApproved(request: $request))
            ) {
                /** @phpstan-var T $submittedObject */
                $submittedObject = $form->getData();
                $this->admin->setSubject(subject: $submittedObject);

                try {
                    $existingObject = $this->admin->update(object: $submittedObject);

                    if ($this->isXmlHttpRequest(request: $request)) {
                        return $this->handleXmlHttpRequestSuccessResponse(
                            request: $request,
                            object: $existingObject
                        );
                    }

                    $this->addFlash(
                        type: 'sonata_flash_success',
                        message: $this->trans(
                            id: 'flash_edit_success',
                            parameters: [
                                '%name%' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $existingObject)
                                ),
                            ],
                            domain: 'SonataAdminBundle'
                        )
                    );

                    // redirect to edit mode
                    return $this->redirectTo(request: $request, object: $existingObject);
                } catch (ModelManagerException $e) {
                    $this->handleModelManagerException(exception: $e);

                    $isFormValid = false;
                } catch (LockException) {
                    $this->addFlash(
                        type: 'sonata_flash_error',
                        message: $this->trans(
                            id: 'flash_lock_error',
                            parameters: [
                                '%name%' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $existingObject)
                                ),
                                '%link_start%' => sprintf(
                                    '<a href="%s">',
                                    $this->admin->generateObjectUrl(name: 'edit', object: $existingObject)
                                ),
                                '%link_end%' => '</a>',
                            ],
                            domain: 'SonataAdminBundle'
                        )
                    );
                }
            }

            // show an error message if the form failed validation
            if (!$isFormValid) {
                if (
                    $this->isXmlHttpRequest(request: $request)
                    && null !== ($response = $this->handleXmlHttpRequestErrorResponse(request: $request, form: $form))
                ) {
                    return $response;
                }

                $this->addFlash(
                    type: 'sonata_flash_error',
                    message: $this->trans(
                        id: 'flash_edit_error',
                        parameters: ['%name%' => $this->escapeHtml(s: $this->admin->toString(object: $existingObject))],
                        domain: 'SonataAdminBundle'
                    )
                );
            } elseif ($this->isPreviewRequested(request: $request)) {
                // enable the preview template if the form was valid and preview was requested
                $templateKey = 'preview';
                $this->admin->getShow();
            }
        }

        $formView = $form->createView();
        // set the theme for the current Admin Form
        $this->setFormTheme(formView: $formView, theme: $this->admin->getFormTheme());

        $template = $this->admin->getTemplateRegistry()->getTemplate(name: $templateKey);

        return $this->renderWithExtraParams(
            view: $template,
            parameters: [
                'action' => 'edit',
                'form' => $formView,
                'object' => $existingObject,
                'objectId' => $objectId,
            ],
            response: null
        );
    }

    protected function move($object, $relativePosition, $resolver = null)
    {
        parent::move(object: $object, relativePosition: $relativePosition, resolver: $this->sectionResolver);
    }
}
