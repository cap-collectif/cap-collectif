<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\Entity\District\EventDistrictPositioner;
use Capco\AppBundle\Entity\Event;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\EventDistrictPositionerRepository;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;

class EventDistrictsPersister
{
    public function __construct(
        private readonly EventDistrictPositionerRepository $districtPositionerRepository,
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function persist(array $districtsIds, Event $event)
    {
        $mappedDistrictsIds = [];

        foreach ($districtsIds as $key2 => $districtGlobalId) {
            $mappedDistrictsIds[$key2] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $districtGlobalId, returnId: true);
        }

        $districtsIds = $mappedDistrictsIds;
        $districtEntities = $this->globalDistrictRepository->findByIds(ids: $districtsIds);

        $oldPositioners = $this->districtPositionerRepository->findBy(criteria: [
            'event' => $event,
        ]);

        foreach ($oldPositioners as $key => $oldPositioner) {
            if (!\in_array(needle: $oldPositioner->getDistrict()->getId(), haystack: $districtsIds, strict: true)) {
                $this->em->remove($oldPositioner);
                unset($oldPositioners[$key]);
            }
        }
        $event->setEventDistrictPositioners(eventDistrictPositioners: new ArrayCollection(elements: $oldPositioners));
        $this->recomputePositions(oldPositioners: $oldPositioners);

        $nextPosition = $this->districtPositionerRepository->getNextAvailablePosition(event: $event);
        foreach ($districtEntities as $district) {
            $hasPosition = array_filter(
                array: $oldPositioners,
                callback: fn (EventDistrictPositioner $positioner) => $positioner->getDistrict()->getId() === $district->getId()
            );

            if ($hasPosition) {
                continue;
            }

            $positioner = new EventDistrictPositioner();
            $positioner
                ->setEvent(event: $event)
                ->setDistrict(district: $district)
                ->setPosition(position: $nextPosition++)
            ;

            $this->em->persist($positioner);
        }
    }

    private function recomputePositions(array $oldPositioners): void
    {
        $firstPosition = 1;
        foreach ($oldPositioners as $key => $positioner) {
            $positioner->setPosition($firstPosition++);

            $this->em->persist($positioner);
        }
    }
}
