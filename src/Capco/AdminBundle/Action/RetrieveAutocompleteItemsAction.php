<?php

declare(strict_types=1);

/*
 * This file is part of the Sonata Project package.
 *
 * (c) Thomas Rabaix <thomas.rabaix@sonata-project.org>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Capco\AdminBundle\Action;

use Capco\AppBundle\Search\UserSearch;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Entity\User;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Admin\FieldDescriptionInterface;
use Sonata\AdminBundle\Admin\Pool;
use Sonata\AdminBundle\Datagrid\Pager;
use Sonata\AdminBundle\Filter\FilterInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class RetrieveAutocompleteItemsAction
{
    public function __construct(
        private readonly Pool $pool,
        private readonly UserSearch $userSearch
    ) {}

    /**
     * Retrieve list of items for autocomplete form field.
     *
     * @return JsonResponse
     *
     * @throws \RuntimeException
     * @throws AccessDeniedException
     */
    public function __invoke(Request $request)
    {
        $admin = $this->pool->getInstance(
            code: RequestParameter::get(request: $request, key: 'admin_code') ?? RequestParameter::get(request: $request, key: '_sonata_admin')
        );
        $admin->setRequest(request: $request);
        $context = RequestParameter::get(request: $request, key: '_context', default: '');

        if ('filter' === $context) {
            $admin->checkAccess(action: 'list');
        } elseif (!$admin->hasAccess(action: 'create') && !$admin->hasAccess(action: 'edit')) {
            throw new AccessDeniedException();
        }

        // subject will be empty to avoid unnecessary database requests and keep autocomplete function fast
        $admin->setSubject(subject: $admin->getNewInstance());

        if ('filter' === $context) {
            // filter
            $fieldDescription = $this->retrieveFilterFieldDescription(
                admin: $admin,
                field: RequestParameter::get(request: $request, key: 'field')
            );
            $filterAutocomplete = $admin->getDatagrid()->getFilter(name: $fieldDescription->getName());
            $entity = $filterAutocomplete->getOption(name: 'field_options')['class'];

            $property = $filterAutocomplete->getFieldOption(name: 'property');
            $callback = $filterAutocomplete->getFieldOption(name: 'callback');
            $minimumInputLength = $filterAutocomplete->getFieldOption(name: 'minimum_input_length', default: 3);
            $itemsPerPage = $filterAutocomplete->getFieldOption(name: 'items_per_page', default: 10);
            $reqParamPageNumber = $filterAutocomplete->getFieldOption(
                name: 'req_param_name_page_number',
                default: '_page'
            );
            $toStringCallback = $filterAutocomplete->getFieldOption(name: 'to_string_callback');
            $targetAdminAccessAction = $filterAutocomplete->getFieldOption(
                name: 'target_admin_access_action',
                default: 'list'
            );
        } else {
            // create/edit form
            $fieldDescription = $this->retrieveFormFieldDescription(admin: $admin, field: RequestParameter::get(request: $request, key: 'field'));
            $formAutocomplete = $admin->getForm()->get(name: $fieldDescription->getName());
            $formAutocompleteConfig = $formAutocomplete->getConfig();
            $entity = $formAutocompleteConfig->getOption(name: 'class');

            if ($formAutocompleteConfig->getAttribute(name: 'disabled')) {
                throw new AccessDeniedException(message: 'Autocomplete list can`t be retrieved because the form element is disabled or read_only.');
            }

            $property = $formAutocompleteConfig->getAttribute(name: 'property');
            $callback = $formAutocompleteConfig->getAttribute(name: 'callback');
            $minimumInputLength = $formAutocompleteConfig->getAttribute(name: 'minimum_input_length');
            $itemsPerPage = $formAutocompleteConfig->getAttribute(name: 'items_per_page');
            $reqParamPageNumber = $formAutocompleteConfig->getAttribute(
                name: 'req_param_name_page_number'
            );
            $toStringCallback = $formAutocompleteConfig->getAttribute(name: 'to_string_callback');
            $targetAdminAccessAction = $formAutocompleteConfig->getAttribute(
                name: 'target_admin_access_action'
            );
        }

        $searchText = RequestParameter::get(request: $request, key: 'q');

        // START CUSTOM CAPCO CODE
        if (User::class === $entity) {
            $items = [];

            $properties = explode(separator: ',', string: (string) $property);
            $users = $this->userSearch->searchUsers(terms: $searchText, fields: $properties);
            if ($users['count'] > 0) {
                foreach ($users['users'] as $user) {
                    $label = '';

                    foreach ($properties as $property) {
                        $getter = 'get' . ucfirst(string: $property);
                        $label .= $user->{$getter}() . ' - ';
                    }

                    $items[] = ['id' => $user->getId(), 'label' => rtrim(string: $label, characters: ' - ')];
                }

                return new JsonResponse(data: [
                    'status' => 'OK',
                    'more' => false,
                    'items' => $items,
                ]);
            }

            $property = 'username';
        }
        // END CUSTOM CAPCO CODE

        $targetAdmin = $fieldDescription->getAssociationAdmin();

        // check user permission
        $targetAdmin->checkAccess($targetAdminAccessAction);

        if (mb_strlen(string: (string) $searchText, encoding: 'UTF-8') < $minimumInputLength) {
            return new JsonResponse(
                data: ['status' => 'KO', 'message' => 'Too short search string.'],
                status: 403
            );
        }

        $targetAdmin->setFilterPersister(null);
        $datagrid = $targetAdmin->getDatagrid();

        if (null !== $callback) {
            if (!\is_callable(value: $callback)) {
                throw new \RuntimeException(message: 'Callback does not contain callable function.');
            }

            \call_user_func($callback, $targetAdmin, $property, $searchText);
        } else {
            if (\is_array(value: $property)) {
                // multiple properties
                foreach ($property as $prop) {
                    if (!$datagrid->hasFilter($prop)) {
                        throw new \RuntimeException(message: sprintf('To retrieve autocomplete items, you should add filter "%s" to "%s" in configureDatagridFilters() method.', $prop, $targetAdmin::class));
                    }

                    $filter = $datagrid->getFilter($prop);
                    $filter->setCondition(FilterInterface::CONDITION_OR);

                    $datagrid->setValue($filter->getFormName(), null, $searchText);
                }
            } else {
                if (!$datagrid->hasFilter($property)) {
                    throw new \RuntimeException(message: sprintf('To retrieve autocomplete items, you should add filter "%s" to "%s" in configureDatagridFilters() method.', $property, $targetAdmin::class));
                }

                $datagrid->setValue(
                    $datagrid->getFilter($property)->getFormName(),
                    null,
                    $searchText
                );
            }
        }

        $datagrid->setValue('_per_page', null, $itemsPerPage);
        $datagrid->setValue('_page', null, $request->query->get(key: $reqParamPageNumber, default: 1));
        $datagrid->buildPager();

        /** @var Pager $pager */
        $pager = $datagrid->getPager();

        $items = [];
        $results = $pager->getCurrentPageResults();

        foreach ($results as $entity) {
            if (null !== $toStringCallback) {
                if (!\is_callable(value: $toStringCallback)) {
                    throw new \RuntimeException(message: 'Option "to_string_callback" does not contain callable function.');
                }

                $label = \call_user_func($toStringCallback, $entity, $property);
            } else {
                $resultMetadata = $targetAdmin->getObjectMetadata($entity);
                $label = $resultMetadata->getTitle();
            }

            $items[] = [
                'id' => $admin->id(model: $entity),
                'label' => $label,
            ];
        }

        return new JsonResponse(data: [
            'status' => 'OK',
            'more' => !$pager->isLastPage(),
            'items' => $items,
        ]);
    }

    /**
     * Retrieve the filter field description given by field name.
     *
     * @param string $field
     *
     * @return FieldDescriptionInterface
     *
     * @throws \RuntimeException
     */
    private function retrieveFilterFieldDescription(AdminInterface $admin, $field)
    {
        $admin->getFilterFieldDescriptions();

        $fieldDescription = $admin->getFilterFieldDescription(name: $field);

        if (!$fieldDescription) {
            throw new \RuntimeException(message: sprintf('The field "%s" does not exist.', $field));
        }

        if (null === $fieldDescription->getTargetModel()) {
            throw new \RuntimeException(message: sprintf('No associated entity with field "%s".', $field));
        }

        return $fieldDescription;
    }

    /**
     * Retrieve the form field description given by field name.
     *
     * @param string $field
     *
     * @return FieldDescriptionInterface
     *
     * @throws \RuntimeException
     */
    private function retrieveFormFieldDescription(AdminInterface $admin, $field)
    {
        $admin->getFormFieldDescriptions();

        $fieldDescription = $admin->getFormFieldDescription(name: $field);

        if (!$fieldDescription) {
            throw new \RuntimeException(message: sprintf('The field "%s" does not exist.', $field));
        }

        if (null === $fieldDescription->getTargetModel()) {
            throw new \RuntimeException(message: sprintf('No associated entity with field "%s".', $field));
        }

        return $fieldDescription;
    }
}
