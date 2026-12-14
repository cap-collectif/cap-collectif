<?php

namespace Capco\AppBundle\EventListener;

use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Mapping\ClassMetadataInfo;

/**
 * @see http://blog.theodo.fr/2013/11/dynamic-mapping-in-doctrine-and-symfony-how-to-extend-entities/
 * @see http://docs.doctrine-project.org/projects/doctrine-orm/en/latest/reference/php-mapping.html
 */
class DynamicRelationSubscriber implements EventSubscriber
{
    public function __construct(
        private readonly array $traits
    ) {}

    public function getSubscribedEvents(): array
    {
        return ['loadClassMetadata'];
    }

    public function loadClassMetadata(LoadClassMetadataEventArgs $eventArgs)
    {
        /** @var ClassMetadataInfo $metadata */
        $metadata = $eventArgs->getClassMetadata();

        foreach ($this->traits as $trait => $params) {
            switch ($trait) {
                case 'selflinkable':
                    if (
                        \count(
                            value: array_intersect(
                                class_implements(object_or_class: $metadata->getName()),
                                $params['interfaces']
                            )
                        ) > 0
                    ) {
                        $metadata->mapManyToMany(mapping: [
                            'targetEntity' => $metadata->getName(),
                            'fieldName' => 'childConnections',
                            'cascade' => ['persist'],
                            'inversedBy' => 'parentConnections',
                            'joinTable' => [
                                'name' => $metadata->getTableName() . '_relation',
                            ],
                        ]);
                        $metadata->mapManyToMany(mapping: [
                            'targetEntity' => $metadata->getName(),
                            'fieldName' => 'parentConnections',
                            'cascade' => ['persist'],
                            'mappedBy' => 'childConnections',
                        ]);
                    }

                    break;

                case 'votable':
                    if (
                        \count(
                            value: array_intersect(
                                class_implements(object_or_class: $metadata->getName()),
                                $params['interfaces']
                            )
                        ) > 0
                    ) {
                        if (\array_key_exists(key: 'votes', array: $metadata->getReflectionProperties())) {
                            break;
                        }

                        $fieldName = lcfirst(
                            string: substr(string: $metadata->getName(), offset: strrpos(haystack: $metadata->getName(), needle: '\\') + 1)
                        );

                        $metadata->mapOneToMany(mapping: [
                            'targetEntity' => $metadata->getName() . 'Vote',
                            'fieldName' => 'votes',
                            'cascade' => ['persist', 'remove'],
                            'orphanRemoval' => true,
                            'mappedBy' => $fieldName,
                        ]);
                    }

                    break;
            }
        }
    }
}
