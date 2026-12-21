<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\NotificationsConfiguration\QuestionnaireNotificationConfiguration;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Security\ProposalFormVoter;
use Capco\AppBundle\Utils\RequestParameter;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProposalFormController extends CRUDController
{
    public function duplicateAction(Request $request)
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $filters = ['_sort_order' => 'DESC', '_sort_by' => 'createdAt'];

        /** @var ProposalForm $object */
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw new NotFoundHttpException(message: sprintf('unable to find the object with id: %s', $id));
        }

        $translator = $this->get(id: 'translator');
        $em = $this->get(id: 'doctrine.orm.entity_manager');
        $clonedProposalForm = clone $object;
        $clonedProposalForm->setTitle(title: $translator->trans('copy-of') . ' ' . $object->getTitle());
        $evaluationForm = $clonedProposalForm->getEvaluationForm();

        if (null !== $evaluationForm) {
            $evaluationForm->setTitle(
                title: $translator->trans('copy-of') . ' ' . $evaluationForm->getTitle()
            );
            foreach ($evaluationForm->getQuestions() as $qaq) {
                $em->persist($qaq);
                $em->persist($qaq->getQuestion());
            }

            $notificationsConfiguration = $evaluationForm->getNotificationsConfiguration();

            $newNotificationsConfiguration = (new QuestionnaireNotificationConfiguration())
                ->setOnQuestionnaireReplyUpdate(
                    onQuestionnaireReplyUpdate: $notificationsConfiguration->isOnQuestionnaireReplyUpdate()
                )
                ->setOnQuestionnaireReplyCreate(
                    onQuestionnaireReplyCreate: $notificationsConfiguration->isOnQuestionnaireReplyCreate()
                )
                ->setOnQuestionnaireReplyDelete(
                    onQuestionnaireReplyDelete: $notificationsConfiguration->isOnQuestionnaireReplyDelete()
                )
                ->setEmail(email: $notificationsConfiguration->getEmail())
                ->setQuestionnaire($evaluationForm)
            ;

            $evaluationForm->setNotificationsConfiguration(notificationsConfiguration: $newNotificationsConfiguration);
        }

        foreach ($clonedProposalForm->getQuestions() as $qaq) {
            $em->persist($qaq);
            $em->persist($qaq->getQuestion());
        }

        $em->persist($clonedProposalForm);
        $em->flush();

        $this->addFlash(type: 'sonata_flash_success', message: 'your-form-has-been-duplicated');

        return new RedirectResponse(url: $this->admin->generateUrl(name: 'list', parameters: ['filter' => $filters]));
    }

    public function editAction(Request $request): Response
    {
        $this->throwIfNoAccess();

        return parent::editAction(request: $request);
    }

    private function throwIfNoAccess(): void
    {
        if (!$this->isGranted(attribute: ProposalFormVoter::EDIT, subject: $this->admin->getSubject())) {
            throw $this->createAccessDeniedException();
        }
    }
}
