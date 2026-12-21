<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Utils\RequestParameter;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionInterface;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class CRUDController extends AbstractSonataCrudController
{
    public function editAction(Request $request): Response
    {
        // the key used to lookup the template
        $templateKey = 'edit';

        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $existingObject = $this->admin->getObject(id: $id);

        if (!$existingObject) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id: %s', $id));
        }

        $this->checkParentChildAssociation(request: $request, object: $existingObject);

        $this->admin->checkAccess(action: 'edit', object: $existingObject);

        $preResponse = $this->preEdit(request: $request, object: $existingObject);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $this->admin->setSubject(subject: $existingObject);
        $objectId = $this->admin->getNormalizedIdentifier(model: $existingObject);

        /** @var Form $form */
        $form = $this->admin->getForm();
        $form->setData(modelData: $existingObject);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if (
                $isFormValid
                && (!$this->isInPreviewMode(request: $request) || $this->isPreviewApproved(request: $request))
            ) {
                $submittedObject = $form->getData();
                if ($form->has(name: 'districts')) {
                    $submittedDistricts = $form->get(name: 'districts')
                        ? $form->get(name: 'districts')->getData()
                        : null;

                    if (null !== $submittedDistricts) {
                        $em = $this->container->get('doctrine.orm.entity_manager');
                        $repository = $em->getRepository(ProjectDistrictPositioner::class);
                        $repository->deleteExistingPositionersForProject($existingObject->getId());
                        $em->flush();

                        $positioners = [];
                        $position = 0;
                        foreach ($submittedDistricts as $district) {
                            $positioner = new ProjectDistrictPositioner();
                            $positioner
                                ->setDistrict(district: $district)
                                ->setProject(project: $existingObject)
                                ->setPosition(position: $position++)
                            ;

                            $positioners[] = $positioner;
                        }
                        $submittedObject->setProjectDistrictPositioners($positioners);
                    }
                }

                $this->admin->setSubject(subject: $submittedObject);

                try {
                    $existingObject = $this->admin->update(object: $submittedObject);

                    if ($this->isXmlHttpRequest(request: $request)) {
                        return $this->renderJson(
                            data: [
                                'result' => 'ok',
                                'objectId' => $objectId,
                                'objectName' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $existingObject)
                                ),
                            ],
                            status: 200,
                            headers: []
                        );
                    }

                    $this->addFlash(
                        type: 'sonata_flash_success',
                        message: $this->trans(
                            id: 'success.edition.flash',
                            parameters: [
                                'name' => $this->escapeHtml(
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
                                'name' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $existingObject)
                                ),
                                'link_start' => '<a href="'
                                    . $this->admin->generateObjectUrl(name: 'edit', object: $existingObject)
                                    . '">',
                                'link_end' => '</a>',
                            ],
                            domain: 'SonataAdminBundle'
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
                            parameters: [
                                'name' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $existingObject)
                                ),
                            ],
                            domain: 'SonataAdminBundle'
                        )
                    );
                }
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

    public function createAction(Request $request): Response
    {
        // the key used to lookup the template
        $templateKey = 'edit';

        $this->admin->checkAccess(action: 'create');

        $class = new \ReflectionClass(
            objectOrClass: $this->admin->hasActiveSubClass()
                ? $this->admin->getActiveSubClass()
                : $this->admin->getClass()
        );

        if ($class->isAbstract()) {
            return $this->renderWithExtraParams(
                view: '@SonataAdmin/CRUD/select_subclass.html.twig',
                parameters: [
                    'base_template' => $this->getBaseTemplate(),
                    'admin' => $this->admin,
                    'action' => 'create',
                ],
                response: null
            );
        }

        $newObject = $this->admin->getNewInstance();

        $preResponse = $this->preCreate(request: $request, object: $newObject);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $this->admin->setSubject(subject: $newObject);

        $form = $this->admin->getForm();

        $form->setData(modelData: $newObject);
        $form->handleRequest(request: $request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if (
                $isFormValid
                && (!$this->isInPreviewMode(request: $request) || $this->isPreviewApproved(request: $request))
            ) {
                $submittedObject = $form->getData();
                $this->admin->setSubject(subject: $submittedObject);
                $this->admin->checkAccess(action: 'create', object: $submittedObject);

                try {
                    $newObject = $this->admin->create(object: $submittedObject);

                    if ($this->isXmlHttpRequest(request: $request)) {
                        return $this->renderJson(
                            data: [
                                'result' => 'ok',
                                'objectId' => $newObject->getId(),
                                'objectName' => $this->escapeHtml(
                                    s: $this->admin->toString(object: $newObject)
                                ),
                            ],
                            status: 200,
                            headers: []
                        );
                    }

                    $this->addFlash(
                        type: 'sonata_flash_success',
                        message: $this->trans(
                            id: 'success.creation.flash',
                            parameters: ['name' => $this->escapeHtml(s: $this->admin->toString(object: $newObject))],
                            domain: 'SonataAdminBundle'
                        )
                    );

                    // redirect to edit mode
                    return $this->redirectTo(request: $request, object: $newObject);
                } catch (ModelManagerException $e) {
                    $this->handleModelManagerException(exception: $e);

                    $isFormValid = false;
                }
            }

            // show an error message if the form failed validation
            if (!$isFormValid) {
                $this->addFlash(
                    type: 'sonata_flash_error',
                    message: $this->trans(
                        id: 'error.creation.flash',
                        parameters: ['name' => $this->escapeHtml(s: $this->admin->toString(object: $newObject))],
                        domain: 'SonataAdminBundle'
                    )
                );
            } elseif ($this->isPreviewRequested(request: $request)) {
                // pick the preview template if the form was valid and preview was requested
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
                'action' => 'create',
                'form' => $formView,
                'object' => $newObject,
                'objectId' => null,
            ],
            response: null
        );
    }

    public function deleteAction(Request $request): Response
    {
        // NEXT_MAJOR: Remove the unused $id parameter
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id: %s', $id));
        }

        $this->checkParentChildAssociation(request: $request, object: $object);

        $this->admin->checkAccess(action: 'delete', object: $object);

        $preResponse = $this->preDelete(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        if (Request::METHOD_DELETE === $request->getMethod()) {
            // check the csrf token
            $this->validateCsrfToken(request: $request, intention: 'sonata.delete');

            $objectName = $this->admin->toString(object: $object);

            try {
                $this->admin->delete(object: $object);

                if ($this->isXmlHttpRequest(request: $request)) {
                    return $this->renderJson(data: ['result' => 'ok'], status: Response::HTTP_OK, headers: []);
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
                    return $this->renderJson(data: ['result' => 'error'], status: Response::HTTP_OK, headers: []);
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

            return $this->redirectToList();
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

    /**
     * @return JsonResponse
     *                      Method from Sonata Admin HelperController used to fetch items in autocompletion.
     *                      Extended to allow additional conditions in query
     */
    protected function retrieveAutocompleteItems(Request $request, mixed $conditions = [])
    {
        $pool = $this->get(id: 'sonata.admin.pool');
        $admin = $pool->getInstance(RequestParameter::get(request: $request, key: 'admin_code'));
        $admin->setRequest($request);
        $context = RequestParameter::get(request: $request, key: '_context', default: '');

        if ('filter' === $context && false === $admin->isGranted('LIST')) {
            throw $this->createAccessDeniedException();
        }

        if (
            'filter' !== $context
            && false === $admin->isGranted('CREATE')
            && false === $admin->isGranted('EDIT')
        ) {
            throw $this->createAccessDeniedException();
        }

        // subject will be empty to avoid unnecessary database requests and keep autocomplete function fast
        $admin->setSubject($admin->getNewInstance());

        if ('filter' === $context) {
            // filter
            $fieldDescription = $this->retrieveFilterFieldDescription(
                $admin,
                RequestParameter::get(request: $request, key: 'field')
            );
            $filterAutocomplete = $admin->getDatagrid()->getFilter($fieldDescription->getName());

            $property = $filterAutocomplete->getFieldOption('property');
            $callback = $filterAutocomplete->getFieldOption('callback');
            $minimumInputLength = $filterAutocomplete->getFieldOption('minimum_input_length', 3);
            $itemsPerPage = $filterAutocomplete->getFieldOption('items_per_page', 10);
            $reqParamPageNumber = $filterAutocomplete->getFieldOption(
                'req_param_name_page_number',
                '_page'
            );
            $toStringCallback = $filterAutocomplete->getFieldOption('to_string_callback');
        } else {
            // create/edit form
            $fieldDescription = $this->retrieveFormFieldDescription(admin: $admin, field: RequestParameter::get(request: $request, key: 'field'));
            $formAutocomplete = $admin->getForm()->get($fieldDescription->getName());

            if ($formAutocomplete->getConfig()->getAttribute('disabled')) {
                throw $this->createAccessDeniedException(message: 'Autocomplete list can`t be retrieved because the form element is disabled or read_only.');
            }

            $property = $formAutocomplete->getConfig()->getAttribute('property');
            $callback = $formAutocomplete->getConfig()->getAttribute('callback');
            $minimumInputLength = $formAutocomplete
                ->getConfig()
                ->getAttribute('minimum_input_length')
            ;
            $itemsPerPage = $formAutocomplete->getConfig()->getAttribute('items_per_page');
            $reqParamPageNumber = $formAutocomplete
                ->getConfig()
                ->getAttribute('req_param_name_page_number')
            ;
            $toStringCallback = $formAutocomplete->getConfig()->getAttribute('to_string_callback');
        }

        $searchText = RequestParameter::get(request: $request, key: 'q');

        $targetAdmin = $fieldDescription->getAssociationAdmin();

        // check user permission
        if (false === $targetAdmin->isGranted('LIST')) {
            throw $this->createAccessDeniedException();
        }

        if (mb_strlen(string: (string) $searchText, encoding: 'UTF-8') < $minimumInputLength) {
            return new JsonResponse(
                data: ['status' => 'KO', 'message' => 'Too short search string.'],
                status: 403
            );
        }

        $targetAdmin->setPersistFilters(false);
        $datagrid = $targetAdmin->getDatagrid();

        if (null !== $callback) {
            if (!\is_callable(value: $callback)) {
                throw new \RuntimeException(message: 'Callback does not contain callable function.');
            }

            $callback($targetAdmin, $property, $searchText);
        } else {
            if (\is_array(value: $property)) {
                // multiple properties
                foreach ($property as $prop) {
                    if (!$datagrid->hasFilter($prop)) {
                        throw new \RuntimeException(message: sprintf('To retrieve autocomplete items, you should add filter "%s" to "%s" in configureDatagridFilters() method.', $prop, $targetAdmin::class));
                    }

                    $filter = $datagrid->getFilter($prop);
                    $filter->setCondition(FilterInterface::CONDITION_OR);

                    $datagrid->setValue($prop, null, $searchText);
                }
            } else {
                if (!$datagrid->hasFilter($property)) {
                    throw new \RuntimeException(message: sprintf('To retrieve autocomplete items, you should add filter "%s" to "%s" in configureDatagridFilters() method.', $property, $targetAdmin::class));
                }

                $datagrid->setValue($property, null, $searchText);
            }
        }

        foreach ($conditions as $field => $value) {
            if (!$datagrid->hasFilter($field)) {
                throw new \RuntimeException(message: sprintf('To retrieve autocomplete items, you should add filter "%s" to "%s" in configureDatagridFilters() method.', $field, $targetAdmin::class));
            }
            $datagrid->setValue($field, null, $value);
        }

        $datagrid->setValue('_per_page', null, $itemsPerPage);
        $datagrid->setValue('_page', null, $request->query->get(key: $reqParamPageNumber, default: 1));

        $datagrid->buildPager();

        $pager = $datagrid->getPager();

        $items = [];
        $results = $pager->getResults();

        foreach ($results as $entity) {
            if (null !== $toStringCallback) {
                if (!\is_callable(value: $toStringCallback)) {
                    throw new \RuntimeException(message: 'Option "to_string_callback" does not contain callable function.');
                }

                $label = \call_user_func($toStringCallback, $entity, $property);
            } else {
                $resultMetadata = $targetAdmin->getObjectMetadata($entity);
                $label = $resultMetadata->getTitle();
            }

            $items[] = ['id' => $admin->id($entity), 'label' => $label];
        }

        return new JsonResponse(data: [
            'status' => 'OK',
            'more' => !$pager->isLastPage(),
            'items' => $items,
        ]);
    }

    /**
     * Method from Sonata Admin HelperController.
     */
    protected function retrieveFormFieldDescription(
        AdminInterface $admin,
        mixed $field
    ): FieldDescriptionInterface {
        $admin->getFormFieldDescriptions();

        $fieldDescription = $admin->getFormFieldDescription(name: $field);

        if (!$fieldDescription) {
            throw new \RuntimeException(message: sprintf('The field "%s" does not exist.', $field));
        }

        if ('sonata_type_model_autocomplete' !== $fieldDescription->getType()) {
            throw new \RuntimeException(message: sprintf('Unsupported form type "%s" for field "%s".', $fieldDescription->getType(), $field));
        }

        if (null === $fieldDescription->getTargetModel()) {
            throw new \RuntimeException(message: sprintf('No associated entity with field "%s".', $field));
        }

        return $fieldDescription;
    }

    /**
     * @throws \Exception
     */
    protected function handleModelManagerException(\Throwable $exception): void
    {
        if ($this->get(id: 'kernel')->isDebug()) {
            throw $exception;
        }

        $context = ['exception' => $exception];
        if ($exception->getPrevious()) {
            $context['previous_exception_message'] = $exception->getPrevious()->getMessage();
        }
        $this->getLogger()->error(message: $exception->getMessage(), context: $context);
    }

    /**
     * Redirect the user depend on this choice.
     */
    protected function redirectTo(Request $request, object $object): RedirectResponse
    {
        $url = false;

        if (null !== RequestParameter::get(request: $request, key: 'btn_update_and_list')) {
            return $this->redirectToList();
        }
        if (null !== RequestParameter::get(request: $request, key: 'btn_create_and_list')) {
            return $this->redirectToList();
        }

        if (null !== RequestParameter::get(request: $request, key: 'btn_create_and_create')) {
            $params = [];
            if ($this->admin->hasActiveSubClass()) {
                $params['subclass'] = RequestParameter::get(request: $request, key: 'subclass');
            }
            $url = $this->admin->generateUrl(name: 'create', parameters: $params);
        }

        if ('DELETE' === $request->getMethod()) {
            return $this->redirectToList();
        }

        if (!$url) {
            foreach (['edit', 'show'] as $route) {
                if ($this->admin->hasRoute(name: $route) && $this->admin->hasAccess(action: $route, object: $object)) {
                    $url = $this->admin->generateObjectUrl(name: $route, object: $object);

                    break;
                }
            }
        }

        if (!$url) {
            return $this->redirectToList();
        }

        return new RedirectResponse(url: $url);
    }
}
