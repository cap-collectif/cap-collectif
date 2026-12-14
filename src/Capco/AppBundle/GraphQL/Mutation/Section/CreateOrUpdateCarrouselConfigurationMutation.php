<?php

namespace Capco\AppBundle\GraphQL\Mutation\Section;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Section\SectionCarrouselElement;
use Capco\AppBundle\Form\SectionType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;

class CreateOrUpdateCarrouselConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    final public const TOO_MANY_CARROUSEL_ITEMS = 'TOO_MANY_CARROUSEL_ITEMS';
    final public const INVALID_FORM = 'INVALID_FORM';
    final public const MAX_CARROUSEL_ITEMS = 8;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    /**
     * @return array<string, null|Section|string>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $arguments = $args->getArrayCopy();

        /**
         * @var Section $sectionCarrousel
         */
        $sectionCarrousel = $this->sectionRepository->findOneBy(criteria: ['type' => $arguments['type']]);

        $sectionCarrouselElementToCreate = $this->createOrUpdateHomePageCarrouselSectionConfiguration(arguments: $arguments);
        if ($sectionCarrousel->getSectionCarrouselElements()->count() + \count(value: $sectionCarrouselElementToCreate) > self::MAX_CARROUSEL_ITEMS) {
            return [
                'homePageCarrouselSectionConfiguration' => null,
                'errorCode' => self::TOO_MANY_CARROUSEL_ITEMS,
            ];
        }

        unset($arguments['carrouselElements'], $arguments['type']);

        $form = $this->formFactory->create(type: SectionType::class, data: $sectionCarrousel);
        $form->submit(submittedData: $arguments, clearMissing: false);

        if ($form->isSubmitted() && !$form->isValid()) {
            return ['errorCode' => self::INVALID_FORM];
        }

        foreach ($sectionCarrouselElementToCreate as $sectionCarrouselElement) {
            $sectionCarrousel->addSectionCarrouselElement(sectionCarrouselElement: $sectionCarrouselElement);
            $this->em->persist($sectionCarrouselElement);
        }

        $this->em->flush();

        return ['carrouselConfiguration' => $sectionCarrousel, 'errorCode' => null];
    }

    /**
     * @param array<string, array<int, array<string, bool|int|string>>|bool|int> $arguments
     *
     * @return array<SectionCarrouselElement>
     */
    private function createOrUpdateHomePageCarrouselSectionConfiguration(array $arguments): array
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $sectionCarrouselElementsToCreate = [];

        foreach ($arguments['carrouselElements'] as $carrouselElementData) {
            $carrouselElementId = $carrouselElementData['id'] ?? null;

            if (!$carrouselElementId) {
                $sectionCarrouselElementsToCreate[] = $this->createCarrouselElements(carrouselElementData: $carrouselElementData, propertyAccessor: $propertyAccessor);

                continue;
            }

            $this->updateCarrouselElements(carrouselElementData: $carrouselElementData, propertyAccessor: $propertyAccessor);
        }

        return $sectionCarrouselElementsToCreate;
    }

    /**
     * @param array<string, bool|int|string> $carrouselElementData
     */
    private function updateCarrouselElements(array $carrouselElementData, PropertyAccessor $propertyAccessor): void
    {
        $sectionCarrouselElementToUpdate = $this->globalIdResolver->resolve(uuidOrGlobalId: (string) $carrouselElementData['id']);
        unset($carrouselElementData['id']);

        if (!$sectionCarrouselElementToUpdate) {
            throw new \RuntimeException(message: sprintf('Carrousel element global ID: %s not found', $carrouselElementData['id']));
        }

        $this->assignImageToSectionCarrouselElement(carrouselElementData: $carrouselElementData, sectionCarrouselElementToUpdate: $sectionCarrouselElementToUpdate);
        $this->setSectionCarrouselElementData(carrouselElementData: $carrouselElementData, sectionCarrouselElement: $sectionCarrouselElementToUpdate, propertyAccessor: $propertyAccessor);
    }

    /**
     * @param array<string, bool|int|string> $carrouselElementData
     */
    private function createCarrouselElements(array $carrouselElementData, PropertyAccessor $propertyAccessor): SectionCarrouselElement
    {
        $sectionCarrouselElementToCreate = new SectionCarrouselElement();
        $this->assignImageToSectionCarrouselElement(carrouselElementData: $carrouselElementData, sectionCarrouselElementToUpdate: $sectionCarrouselElementToCreate);
        $this->setSectionCarrouselElementData(carrouselElementData: $carrouselElementData, sectionCarrouselElement: $sectionCarrouselElementToCreate, propertyAccessor: $propertyAccessor);

        return $sectionCarrouselElementToCreate;
    }

    /**
     * @param array<string, null|bool|int|string> $carrouselElementData
     */
    private function setSectionCarrouselElementData(
        array $carrouselElementData,
        SectionCarrouselElement $sectionCarrouselElement,
        PropertyAccessor $propertyAccessor
    ): void {
        foreach ($carrouselElementData as $property => $value) {
            if (null !== $value && $propertyAccessor->isWritable(objectOrArray: $sectionCarrouselElement, propertyPath: $property)) {
                $propertyAccessor->setValue(objectOrArray: $sectionCarrouselElement, propertyPath: $property, value: $value);
            }
        }
    }

    /**
     * @param array<string, bool|int|string> $carrouselElementData
     */
    private function assignImageToSectionCarrouselElement(
        array &$carrouselElementData,
        SectionCarrouselElement $sectionCarrouselElementToUpdate
    ): void {
        if (empty($carrouselElementData['image'])) {
            $sectionCarrouselElementToUpdate->setImage(image: null);

            return;
        }

        $id = GlobalId::toGlobalId(type: 'Media', id: $carrouselElementData['image']);
        $image = $this->globalIdResolver->resolve(uuidOrGlobalId: $id);

        if (!$image) {
            throw new \RuntimeException(message: sprintf('Carrousel element image global ID: %s not found', $carrouselElementData['image']));
        }

        $sectionCarrouselElementToUpdate->setImage(image: $image);
        unset($carrouselElementData['image']);
    }
}
