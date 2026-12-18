<?php

namespace Capco\AppBundle\Resolver;

use Capco\AppBundle\Repository\PositionableRepository;
use Capco\AppBundle\Toggle\Manager;

class PositionableResolver
{
    protected $repository;
    protected $toggleManager;

    public function __construct(PositionableRepository $repository, Manager $toggleManager)
    {
        $this->repository = $repository;
        $this->toggleManager = $toggleManager;
    }

    /**
     * @return array
     */
    public function getDisplayableOrdered()
    {
        $all = $this->repository->getAllOrderedByPosition();
        $objects = [];
        foreach ($all as $object) {
            if ($this->isFeatureVisible(object: $object)) {
                $objects[] = $object;
            }
        }

        return $objects;
    }

    /**
     * @return array
     */
    public function getDisplayableEnabledOrdered()
    {
        $all = $this->repository->getEnabledOrderedByPosition();
        $objects = [];
        foreach ($all as $object) {
            if ($this->isFeatureVisible(object: $object)) {
                $objects[] = $object;
            }
        }

        return $objects;
    }

    public function getObjectToSwitch(mixed $reference, mixed $relPos)
    {
        $objects = $this->getDisplayableOrdered();
        foreach ($objects as $index => $object) {
            if ($object === $reference) {
                return $objects[$index + $relPos];
            }
        }
    }

    /**
     * @return bool
     */
    public function isFirst(mixed $object)
    {
        $objects = $this->getDisplayableOrdered();
        if (\count(value: $objects) > 0) {
            return $object === $objects[0];
        }

        return false;
    }

    /**
     * @return bool
     */
    public function isLast(mixed $object)
    {
        $objects = $this->getDisplayableOrdered();
        if (\count(value: $objects) > 0) {
            return $object === $objects[\count(value: $objects) - 1];
        }

        return false;
    }

    protected function isFeatureVisible(mixed $object): bool
    {
        return $this->toggleManager->containsEnabledFeature($object->getAssociatedFeatures());
    }
}
