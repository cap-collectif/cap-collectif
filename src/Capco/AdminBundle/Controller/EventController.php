<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\Security\EventVoter;
use Capco\AppBundle\Utils\RequestParameter;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Sonata\AdminBundle\Controller\CRUDController as Controller;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class EventController extends Controller
{
    // While route en template are not totally managed by admin next, we need to keep it
    public function createAction(Request $request): Response
    {
        if (!$this->isGranted(attribute: EventVoter::CREATE, subject: new Event())) {
            throw $this->createAccessDeniedException();
        }

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/Event/create.html.twig',
            parameters: [
                'action' => 'create',
                'object' => $this->admin->getNewInstance(),
            ],
            response: null
        );
    }

    // While route en template are not totally managed by admin next, we need to keep it
    public function editAction(Request $request): Response
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        if (!$this->isGranted(attribute: EventVoter::EDIT, subject: $this->admin->getSubject())) {
            throw $this->createAccessDeniedException();
        }

        return $this->renderWithExtraParams(
            view: '@CapcoAdmin/Event/edit.html.twig',
            parameters: [
                'action' => 'edit',
                'object' => $this->admin->getObject(id: $id),
                'eventId' => GlobalId::toGlobalId(type: 'Event', id: $id),
            ],
            response: null
        );
    }
}
