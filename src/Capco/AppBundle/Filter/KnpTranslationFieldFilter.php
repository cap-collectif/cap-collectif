<?php

declare(strict_types=1);

namespace Capco\AppBundle\Filter;

use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Form\Type\Filter\DefaultType;
use Sonata\DoctrineORMAdminBundle\Filter\Filter;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

class KnpTranslationFieldFilter extends Filter
{
    /**
     * @param mixed $alias
     * @param mixed $field
     * @param mixed $data
     */
    public function filter(ProxyQueryInterface $queryBuilder, $alias, $field, $data): void
    {
        if (
            !$data
            || !\is_array(value: $data)
            || !\array_key_exists(key: 'value', array: $data)
            || null === $data['value']
        ) {
            return;
        }

        $data['value'] = trim(string: (string) $data['value']);
        if ('' === $data['value']) {
            return;
        }

        $joinAlias = 'tff';

        // verify if the join is not already done
        $aliasAlreadyExists = false;
        foreach ($queryBuilder->getDQLParts()['join'] as $joins) {
            foreach ($joins as $join) {
                if ($join->getAlias() === $joinAlias) {
                    $aliasAlreadyExists = true;

                    break 2;
                }
            }
        }

        if (!$aliasAlreadyExists) {
            $queryBuilder->leftJoin($alias . '.translations', $joinAlias);
        }

        $this->applyWhere(
            query: $queryBuilder,
            parameter: $queryBuilder
                ->expr()
                ->andX(
                    $queryBuilder
                        ->expr()
                        ->like(
                            $joinAlias . ".{$field}",
                            $queryBuilder->expr()->literal('%' . $data['value'] . '%')
                        )
                )
        );

        $this->setActive(active: true);
    }

    public function getDefaultOptions(): array
    {
        return [
            'field_type' => TextType::class,
            'operator_type' => HiddenType::class,
            'operator_options' => [],
        ];
    }

    public function getRenderSettings(): array
    {
        return [
            DefaultType::class,
            [
                'field_type' => $this->getFieldType(),
                'field_options' => $this->getFieldOptions(),
                'operator_type' => $this->getOption(name: 'operator_type'),
                'operator_options' => $this->getOption(name: 'operator_options'),
                'label' => $this->getLabel(),
            ],
        ];
    }

    /**
     * @param mixed $data
     */
    protected function association(ProxyQueryInterface $queryBuilder, $data): array
    {
        $alias = $queryBuilder->entityJoin(associationMappings: $this->getParentAssociationMappings());

        return [$this->getOption(name: 'alias', default: $alias), $this->getFieldName()];
    }
}
