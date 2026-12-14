<?php

namespace Capco\AppBundle\Utils;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class Diff
{
    /**
     * Given two collections of elements that have an ID, returns the ones that are missing from the first.
     */
    public static function fromCollectionsWithId(Collection $a, Collection $b): Collection
    {
        $withId = static fn ($entity) => \is_array(value: $entity) ? isset($entity['id']) : (bool) $entity->getId();
        $getId = static fn ($entity) => \is_array(value: $entity) ? $entity['id'] : $entity->getId();
        $idsFromA = $a->filter(p: $withId)->map(func: $getId);
        $idsFromB = $b->filter(p: $withId)->map(func: $getId);
        $deletedIds = array_diff($idsFromA->toArray(), $idsFromB->toArray());

        $transform = static fn ($id) => $a
            ->filter(p: static fn ($entity) => (\is_array(value: $entity) ? $entity['id'] : $entity->getId()) === $id)
            ->first()
        ;

        $mappedDeletedIds = [];

        foreach ($deletedIds as $key => $id) {
            $mappedDeletedIds[$key] = $transform(id: $id);
        }

        return new ArrayCollection(
            elements: array_values(
                array: $mappedDeletedIds
            )
        );
    }
}
