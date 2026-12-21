<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Security\ConsultationVoter;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Form;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ConsultationController extends CRUDController
{
    public function __construct(
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool,
        private readonly ConsultationStepRepository $consultationStepRepository,
        private readonly ActionLogger $actionLogger
    ) {
        parent::__construct(breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    public function editAction(Request $request): Response
    {
        // this is a copy of editAction from CRUDController, since we need to access the current user to update the form we can't do it in ConsultationAdmin
        $this->throwIfNoAccess();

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

        // start changed parts
        /** * @var User $viewer */
        $viewer = $this->getUser();
        $organization = $viewer->getOrganization();

        $consultationSteps = $organization ? $this->consultationStepRepository->findByOrganization(organization: $organization) : $this->consultationStepRepository->findAll();

        /** @var Form $form */
        $form = $this->admin->getForm();
        $form->add(child: 'step', type: EntityType::class, options: [
            'class' => ConsultationStep::class,
            'choices' => $consultationSteps,
            'required' => false,
        ]);
        // end changed parts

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
                    $projectTitle = $existingObject->getStep()?->getProject()?->getTitle();

                    $this->actionLogger->log(
                        user: $this->getUser(),
                        actionType: LogActionType::EDIT,
                        description: sprintf('Le formulaire de consultation %s%s', $existingObject->getTitle(), sprintf(' du projet %s', $projectTitle)),
                    );

                    $projectTitle = $existingObject->getStep()?->getProject()?->getTitle();

                    $actionDescription = sprintf('le formulaire de consultation %s', $existingObject->getTitle());

                    if (null !== $projectTitle) {
                        $actionDescription .= sprintf(' du projet %s', $projectTitle);
                    }

                    $this->actionLogger->log(
                        user: $this->getUser(),
                        actionType: LogActionType::EDIT,
                        description: $actionDescription,
                    );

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

    protected function redirectTo(Request $request, object $object): RedirectResponse
    {
        if (null !== RequestParameter::get(request: $request, key: 'btn_update_and_list')) {
            return new RedirectResponse(url: '/admin-next/forms?formType=CONSULTATION');
        }

        return parent::redirectTo(request: $request, object: $object);
    }

    private function throwIfNoAccess(): void
    {
        $consultation = $this->admin->getSubject();
        if (!$this->isGranted(attribute: ConsultationVoter::EDIT, subject: $consultation)) {
            throw $this->createAccessDeniedException();
        }
    }
}
