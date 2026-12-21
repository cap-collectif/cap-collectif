<?php

namespace Capco\AdminBundle\Controller;

use Capco\AppBundle\Utils\RequestParameter;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

abstract class PositionableController extends CRUDController
{
    public function __construct(
        private readonly string $resolverName,
        BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        Pool $pool
    ) {
        parent::__construct(breadcrumbsBuilder: $breadcrumbsBuilder, pool: $pool);
    }

    public function upAction(Request $request)
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        $this->move(object: $object, relativePosition: -1);

        return new RedirectResponse(
            url: $this->admin->generateUrl(name: 'list', parameters: ['filter' => $this->admin->getFilterParameters()])
        );
    }

    public function downAction(Request $request)
    {
        $id = RequestParameter::get(request: $request, key: $this->admin->getIdParameter());
        $object = $this->admin->getObject(id: $id);

        $this->move(object: $object, relativePosition: 1);

        return new RedirectResponse(
            url: $this->admin->generateUrl(name: 'list', parameters: ['filter' => $this->admin->getFilterParameters()])
        );
    }

    protected function move($object, $relativePosition, $resolver = null)
    {
        if (!$object) {
            throw $this->createNotFoundException(message: 'Unable to find the object');
        }

        if (false === $this->admin->isGranted(name: 'EDIT', object: $object)) {
            throw $this->createAccessDeniedException();
        }

        if (!$resolver) {
            $resolver = $this->resolverName;
        }

        // Object to switch position with
        $objectToSwitch = $resolver->getObjectToSwitch($object, $relativePosition);

        if ($objectToSwitch) {
            // Switch position
            $oldPosition = $object->getPosition();
            $object->setPosition($objectToSwitch->getPosition());
            $objectToSwitch->setPosition($oldPosition);

            // Save the two objects
            $this->admin->update(object: $object);
            $this->admin->update(object: $objectToSwitch);

            // Fix positions for all objects and save 'em
            $objects = $resolver->getDisplayableOrdered();
            foreach ($objects as $index => $sec) {
                if ($sec->getPosition() !== $index) {
                    $sec->setPosition($index);
                    $this->admin->update(object: $sec);
                }
            }
        }
    }
}
