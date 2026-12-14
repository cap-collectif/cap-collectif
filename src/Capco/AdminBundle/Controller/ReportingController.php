<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Notifier\ContributionNotifier;
use Capco\AppBundle\Toggle\Manager;
use Doctrine\Common\Util\ClassUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportingController extends AbstractSonataCrudController
{
    public function showAction(Request $request): Response
    {
        $this->assertObjectExists(request: $request, strict: true);

        $id = $request->get(key: $this->admin->getIdParameter());
        \assert(assertion: null !== $id);
        $object = $this->admin->getObject(id: $id);
        \assert(assertion: null !== $object);

        // Every show link (reporting e-mail sent to administrators, Sonata list...) leads to the Admin Next list,
        // which opens the reporting modal, when the migration feature flag is enabled.
        // Remove this redirection, with the Sonata reporting pages, when the page leaves the rollout.
        if ($this->get(id: Manager::class)->isActive(Manager::unstable__sonata_migration_to_admin_next)) {
            return $this->redirect(url: '/admin-next/reporting?id=' . $object->getId());
        }

        $this->checkParentChildAssociation(request: $request, object: $object);

        $this->admin->checkAccess(action: 'show', object: $object);

        $preResponse = $this->preShow(request: $request, object: $object);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $this->admin->setSubject(subject: $object);

        $fields = $this->admin->getShow();

        return $this->renderWithExtraParams(view: '@CapcoAdmin/Reporting/show.html.twig', parameters: [
            'action' => 'show',
            'object' => $object,
            'elements' => $fields,
            'admin_pool' => $this->pool,
            'breadcrumbs_builder' => $this->breadcrumbsBuilder,
        ]);
    }

    public function disableAction(Request $request)
    {
        $id = $request->get(key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id : %s', $id));
        }

        $related = $object->getRelatedObject();

        if ($related) {
            if ($related instanceof Trashable) {
                $related->setTrashedStatus(status: Trashable::STATUS_INVISIBLE);
            }
            $this->get(id: ContributionNotifier::class)->onModeration($related);
        }
        \assert(assertion: \is_object(value: $related));

        $this->admin->update(object: $related);

        $object->setIsArchived(true);
        $this->admin->update(object: $object);

        // Synchronously index
        $indexer = $this->get(id: Indexer::class);
        $indexer->index(ClassUtils::getClass(object: $related), $related->getId());
        $indexer->finishBulk();

        $this->addFlash(type: 'sonata_flash_success', message: 'admin.action.reporting.disable.success');

        return new RedirectResponse(url: $this->generateUrl(route: 'admin_capco_app_reporting_index'));
    }

    public function trashAction(Request $request)
    {
        $id = $request->get(key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id : %s', $id));
        }

        $related = $object->getRelatedObject();

        if ($related) {
            if ($related instanceof Trashable) {
                $related->setTrashedStatus(status: Trashable::STATUS_VISIBLE);
            }
            $this->get(id: ContributionNotifier::class)->onModeration($related);
        }
        \assert(assertion: \is_object(value: $related));

        $this->admin->update(object: $related);

        $object->setIsArchived(true);
        $this->admin->update(object: $object);

        // Synchronously index
        $indexer = $this->get(id: Indexer::class);
        $indexer->index(ClassUtils::getClass(object: $related), $related->getId());
        $indexer->finishBulk();

        $this->addFlash(type: 'sonata_flash_success', message: 'admin.action.reporting.trash.success');

        return new RedirectResponse(url: $this->generateUrl(route: 'admin_capco_app_reporting_index'));
    }

    public function archiveAction(Request $request)
    {
        $id = $request->get(key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        if (!$object) {
            throw $this->createNotFoundException(message: sprintf('unable to find the object with id : %s', $id));
        }

        $object->setIsArchived(true);
        $this->admin->update(object: $object);

        $this->addFlash(type: 'sonata_flash_success', message: 'admin.action.reporting.archive.success');

        return new RedirectResponse(url: $this->generateUrl(route: 'admin_capco_app_reporting_index'));
    }
}
