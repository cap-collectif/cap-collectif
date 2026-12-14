<?php

namespace Capco\AppBundle\Form\Type;

use Capco\AppBundle\Utils\Diff;
use Doctrine\Common\Collections\ArrayCollection;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

class OrderedCollectionType extends CollectionType
{
    public function __construct(
        private readonly PropertyAccessorInterface $propertyAccessor
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        parent::buildForm(builder: $builder, options: $options);
        $builder->addEventListener(eventName: FormEvents::SUBMIT, listener: function (FormEvent $event) use ($options) {
            $parentForm = $event->getForm()->getParent();
            if (!$parentForm) {
                throw new \LogicException(message: 'The OrderedCollectionType must be used within a form');
            }
            $parent = $parentForm->getData();
            if (!$parent) {
                return;
            }
            $onUpdate = $options['on_update'];
            $field = $event->getForm()->getName();
            $collectionInDb = $this->propertyAccessor->getValue(objectOrArray: $parent, propertyPath: $field);
            $userCollection = new ArrayCollection(elements: $event->getData());
            $position = 0;
            if ($collectionInDb instanceof ArrayCollection) {
                foreach ($userCollection as $item) {
                    if (method_exists(object_or_class: $item, method: 'setPosition')) {
                        $item->setPosition(++$position);
                    }
                }
                $this->propertyAccessor->setValue(objectOrArray: $parent, propertyPath: $field, value: $userCollection);
            } else {
                foreach ($userCollection as $item) {
                    $match = $collectionInDb
                        ->filter(static fn ($i) => $item->getId() && $i->getId() === $item->getId())
                        ->first()
                    ;
                    if ($match) {
                        // If the submitted data contains an item in DB, update it with submitted data
                        // TODO: Maybe find a way to automatically detect change between item from db and submitted item
                        // and calls the appropriate setter with PropertyAccessor, but for the moment it will do the job
                        if ($onUpdate) {
                            $onUpdate($match, $item);
                        }
                        if (method_exists(object_or_class: $match, method: 'setPosition')) {
                            $this->propertyAccessor->setValue(objectOrArray: $match, propertyPath: 'position', value: ++$position);
                        }
                    } elseif (!$item->getId()) {
                        // Else, it is a creation
                        if (method_exists(object_or_class: $item, method: 'setPosition')) {
                            $this->propertyAccessor->setValue(objectOrArray: $item, propertyPath: 'position', value: ++$position);
                        }
                        $this->propertyAccessor->setValue(
                            objectOrArray: $parent,
                            propertyPath: $field,
                            value: array_merge(
                                $this->propertyAccessor->getValue(objectOrArray: $parent, propertyPath: $field)->toArray(),
                                [$item]
                            )
                        );
                    }
                }
                foreach (
                    Diff::fromCollectionsWithId(a: $collectionInDb, b: $userCollection) as $itemToDelete
                ) {
                    $items = $this->propertyAccessor->getValue(objectOrArray: $parent, propertyPath: $field);
                    $this->propertyAccessor->setValue(
                        objectOrArray: $parent,
                        propertyPath: $field,
                        value: $items->filter(static fn ($i) => $i->getId() !== $itemToDelete->getId())
                    );
                }
            }
        });
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        parent::configureOptions(resolver: $resolver);
        $resolver->setDefaults(defaults: [
            'on_update' => null,
            'mapped' => false,
            'allow_add' => true,
            'allow_delete' => true,
            'by_reference' => false,
            'delete_empty' => true,
        ]);
    }
}
