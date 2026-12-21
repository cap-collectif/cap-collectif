<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Utils\RequestParameter;
use Doctrine\Common\Util\ClassUtils;
use Knp\Menu\ItemInterface;
use Sonata\AdminBundle\Admin\AdminExtensionInterface;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Admin\AdminTreeInterface;
use Sonata\AdminBundle\Datagrid\DatagridInterface;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\DependencyInjection\Admin\AbstractTaggedAdmin;
use Sonata\AdminBundle\Exception\AbstractClassException;
use Sonata\AdminBundle\Exception\AdminClassNotFoundException;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionCollection;
use Sonata\AdminBundle\FieldDescription\FieldDescriptionInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelHiddenType;
use Sonata\AdminBundle\Manipulator\ObjectManipulator;
use Sonata\AdminBundle\Object\Metadata;
use Sonata\AdminBundle\Object\MetadataInterface;
use Sonata\AdminBundle\Route\RouteCollection;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\AdminBundle\Security\Acl\Permission\AdminPermissionMap;
use Sonata\AdminBundle\Security\Handler\AclSecurityHandlerInterface;
use Sonata\AdminBundle\Show\ShowMapper;
use Sonata\AdminBundle\Util\ParametersManipulator;
use Sonata\Exporter\Source\SourceIteratorInterface;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface as RoutingUrlGeneratorInterface;
use Symfony\Component\Security\Acl\Model\DomainObjectInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * copy of Sonata\AdminBundle\Admin\AbstractAdmin to remove the final of methods.
 */
abstract class AbstractAdmin extends AbstractTaggedAdmin implements AdminInterface, DomainObjectInterface, AdminTreeInterface
{
    final public const CONTEXT_MENU = 'menu';
    final public const CONTEXT_DASHBOARD = 'dashboard';

    final public const CLASS_REGEX
        = '@
        (?:([A-Za-z0-9]*)\\\)?        # vendor name / app name
        (Bundle\\\)?                  # optional bundle directory
        ([A-Za-z0-9]+?)(?:Bundle)?\\\ # bundle name, with optional suffix
        (
            Entity|Document|Model|PHPCR|CouchDocument|Phpcr|
            Doctrine\\\Orm|Doctrine\\\Phpcr|Doctrine\\\MongoDB|Doctrine\\\CouchDB
        )\\\(.*)@x';

    private const ACTION_TREE = 1;
    private const ACTION_SHOW = 2;
    private const ACTION_EDIT = 4;
    private const ACTION_DELETE = 8;
    private const ACTION_ACL = 16;
    private const ACTION_HISTORY = 32;
    private const ACTION_LIST = 64;
    private const ACTION_BATCH = 128;
    private const INTERNAL_ACTIONS = [
        'tree' => self::ACTION_TREE,
        'show' => self::ACTION_SHOW,
        'edit' => self::ACTION_EDIT,
        'delete' => self::ACTION_DELETE,
        'acl' => self::ACTION_ACL,
        'history' => self::ACTION_HISTORY,
        'list' => self::ACTION_LIST,
        'batch' => self::ACTION_BATCH,
    ];
    private const MASK_OF_ACTION_CREATE = self::ACTION_TREE | self::ACTION_SHOW | self::ACTION_EDIT | self::ACTION_DELETE | self::ACTION_LIST | self::ACTION_BATCH;
    private const MASK_OF_ACTION_SHOW = self::ACTION_EDIT | self::ACTION_HISTORY | self::ACTION_ACL;
    private const MASK_OF_ACTION_EDIT = self::ACTION_SHOW | self::ACTION_DELETE | self::ACTION_ACL | self::ACTION_HISTORY;
    private const MASK_OF_ACTION_HISTORY = self::ACTION_SHOW | self::ACTION_EDIT | self::ACTION_ACL;
    private const MASK_OF_ACTION_ACL = self::ACTION_EDIT | self::ACTION_HISTORY;
    private const MASK_OF_ACTION_LIST = self::ACTION_SHOW | self::ACTION_EDIT | self::ACTION_DELETE | self::ACTION_ACL | self::ACTION_BATCH;
    private const MASK_OF_ACTIONS_USING_OBJECT = self::MASK_OF_ACTION_SHOW | self::MASK_OF_ACTION_EDIT | self::MASK_OF_ACTION_HISTORY | self::MASK_OF_ACTION_ACL;

    private const DEFAULT_LIST_PER_PAGE_RESULTS = 25;
    private const DEFAULT_LIST_PER_PAGE_OPTIONS = [10, 25, 50, 100, 250];

    /**
     * The base route name used to generate the routing information.
     *
     * @var null|string
     */
    protected $baseRouteName;

    /**
     * The base route pattern used to generate the routing information.
     *
     * @var null|string
     */
    protected $baseRoutePattern;

    /**
     * The label class name  (used in the title/breadcrumb ...).
     */
    protected ?string $classnameLabel = null;

    /**
     * Setting to true will enable preview mode for
     * the entity and show a preview button in the
     * edit/create forms.
     *
     * @var bool
     */
    protected $supportsPreviewMode = false;

    /**
     * The list FieldDescription constructed from the configureListField method.
     *
     * @var array<string, FieldDescriptionInterface>
     */
    private $listFieldDescriptions = [];

    /**
     * The show FieldDescription constructed from the configureShowFields method.
     *
     * @var FieldDescriptionInterface[]
     */
    private $showFieldDescriptions = [];

    /**
     * The list FieldDescription constructed from the configureFormField method.
     *
     * @var FieldDescriptionInterface[]
     */
    private $formFieldDescriptions = [];

    /**
     * The filter FieldDescription constructed from the configureFilterField method.
     *
     * @var FieldDescriptionInterface[]
     */
    private $filterFieldDescriptions = [];

    /**
     * The maximum number of page numbers to display in the list.
     *
     * @var int
     */
    private $maxPageLinks = 25;

    /**
     * The translation domain to be used to translate messages.
     *
     * @var string
     */
    private $translationDomain = 'messages';

    /**
     * Array of routes related to this admin.
     *
     * @var null|RouteCollectionInterface
     */
    private $routes;

    /**
     * The subject only set in edit/update/create mode.
     *
     * @var null|object
     *
     * @phpstan-var null|T
     */
    private $subject;

    /**
     * Define a Collection of child admin, ie /admin/order/{id}/order-element/{childId}.
     *
     * @var array<string, AdminInterface<object>>
     */
    private $children = [];

    /**
     * Reference the parent admin.
     *
     * @var null|AdminInterface<object>
     */
    private $parent;

    /**
     * Reference the parent FieldDescription related to this admin
     * only set for FieldDescription which is associated to an Sub Admin instance.
     *
     * @var null|FieldDescriptionInterface
     */
    private $parentFieldDescription;

    /**
     * If true then the current admin is part of the nested admin set (from the url).
     *
     * @var bool
     */
    private $currentChild = false;

    /**
     * The uniqId is used to avoid clashing with 2 admin related to the code
     * ie: a Block linked to a Block.
     *
     * @var null|string
     */
    private $uniqId;

    /**
     * The current request object.
     *
     * @var null|Request
     */
    private $request;

    /**
     * The datagrid instance.
     *
     * @var null|DatagridInterface<ProxyQueryInterface<object>>
     */
    private $datagrid;

    /**
     * @var null|ItemInterface
     */
    private $menu;

    /**
     * @var string[]
     */
    private $formTheme = [];

    /**
     * @var string[]
     */
    private $filterTheme = [];

    /**
     * @var AdminExtensionInterface[]
     *
     * @phpstan-var array<AdminExtensionInterface<T>>
     */
    private $extensions = [];

    /**
     * @var array<string, bool>
     */
    private $cacheIsGranted = [];

    /**
     * @var array<string, string>
     */
    private $parentAssociationMapping = [];

    /**
     * The subclasses supported by the admin class.
     *
     * @var string[]
     *
     * @phpstan-var array<string, class-string<T>>
     */
    private $subClasses = [];

    /**
     * The list collection.
     *
     * @var null|FieldDescriptionCollection<FieldDescriptionInterface>
     */
    private $list;

    /**
     * @var null|FieldDescriptionCollection<FieldDescriptionInterface>
     */
    private $show;

    /**
     * @var null|FormInterface
     */
    private $form;

    /**
     * The cached base route name.
     *
     * @var null|string
     */
    private $cachedBaseRouteName;

    /**
     * The cached base route pattern.
     *
     * @var null|string
     */
    private $cachedBaseRoutePattern;

    /**
     * The form group disposition.
     *
     * @var array<string, mixed>
     */
    private $formGroups = [];

    /**
     * The form tabs disposition.
     *
     * @var array<string, mixed>
     */
    private $formTabs = [];

    /**
     * The view group disposition.
     *
     * @var array<string, mixed>
     */
    private $showGroups = [];

    /**
     * The view tab disposition.
     *
     * @var array<string, mixed>
     */
    private $showTabs = [];

    /**
     * @var array<string, bool>
     */
    private $loaded = [
        'routes' => false,
        'tab_menu' => false,
        'show' => false,
        'list' => false,
        'form' => false,
        'datagrid' => false,
    ];

    public function getExportFormats(): array
    {
        return [
            'json', 'xml', 'csv', 'xls',
        ];
    }

    public function getExportFields(): array
    {
        $fields = $this->configureExportFields();

        foreach ($this->getExtensions() as $extension) {
            $fields = $extension->configureExportFields(admin: $this, fields: $fields);
        }

        return $fields;
    }

    final public function getDataSourceIterator(): SourceIteratorInterface
    {
        $datagrid = $this->getDatagrid();
        $datagrid->buildPager();

        $fields = [];

        foreach ($this->getExportFields() as $key => $field) {
            if (!\is_string(value: $key)) {
                $label = $this->getTranslationLabel(label: $field, context: 'export', type: 'label');
                $key = $this->getTranslator()->trans(id: $label, parameters: [], domain: $this->getTranslationDomain());
            }

            $fields[$key] = $field;
        }

        $query = $datagrid->getQuery();

        return $this->getDataSource()->createIterator(query: $query, fields: $fields);
    }

    final public function initialize(): void
    {
        if (null === $this->classnameLabel) {
            $namespaceSeparatorPos = strrpos(haystack: $this->getClass(), needle: '\\');
            $this->classnameLabel = false !== $namespaceSeparatorPos
                ? substr(string: $this->getClass(), offset: $namespaceSeparatorPos + 1)
                : $this->getClass();
        }

        $this->configure();

        foreach ($this->getExtensions() as $extension) {
            $extension->configure(admin: $this);
        }
    }

    final public function update(object $object): object
    {
        $this->preUpdate(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->preUpdate(admin: $this, object: $object);
        }

        $this->getModelManager()->update(object: $object);

        $this->postUpdate(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->postUpdate(admin: $this, object: $object);
        }

        return $object;
    }

    final public function create(object $object): object
    {
        $this->prePersist(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->prePersist(admin: $this, object: $object);
        }

        $this->getModelManager()->create(object: $object);

        $this->postPersist(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->postPersist(admin: $this, object: $object);
        }

        $this->createObjectSecurity(object: $object);

        return $object;
    }

    final public function delete(object $object): void
    {
        $this->preRemove(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->preRemove(admin: $this, object: $object);
        }

        $this->getSecurityHandler()->deleteObjectSecurity(admin: $this, object: $object);
        $this->getModelManager()->delete(object: $object);

        $this->postRemove(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->postRemove(admin: $this, object: $object);
        }
    }

    public function preBatchAction(string $actionName, ProxyQueryInterface $query, array &$idx, bool $allElements = false): void {}

    final public function getDefaultFilterParameters(): array
    {
        return array_merge(
            $this->getDefaultSortValues(),
            $this->getDefaultFilterValues()
        );
    }

    final public function getFilterParameters(): array
    {
        $parameters = $this->getDefaultFilterParameters();

        // build the values array
        if ($this->hasRequest()) {
            /** @var InputBag|ParameterBag $bag */
            $bag = $this->getRequest()->query;
            if ($bag instanceof InputBag) {
                // symfony 5.1+
                $filters = $bag->all('filter');
            } else {
                $filters = $bag->get(key: 'filter', default: []);
            }
            if (isset($filters[DatagridInterface::PAGE])) {
                $filters[DatagridInterface::PAGE] = (int) $filters[DatagridInterface::PAGE];
            }
            if (isset($filters[DatagridInterface::PER_PAGE])) {
                $filters[DatagridInterface::PER_PAGE] = (int) $filters[DatagridInterface::PER_PAGE];
            }

            // if filter persistence is configured
            if ($this->hasFilterPersister()) {
                // if reset filters is asked, remove from storage
                if ('reset' === $this->getRequest()->query->get(key: 'filters')) {
                    $this->getFilterPersister()->reset(adminCode: $this->getCode());
                }

                // if no filters, fetch from storage
                // otherwise save to storage
                if ([] === $filters) {
                    $filters = $this->getFilterPersister()->get(adminCode: $this->getCode());
                } else {
                    $this->getFilterPersister()->set(adminCode: $this->getCode(), filters: $filters);
                }
            }

            $parameters = ParametersManipulator::merge(parameters: $parameters, newParameters: $filters);

            if (!empty($this->datagridValues)) {
                $orderKeys = [DatagridInterface::SORT_ORDER, DatagridInterface::SORT_BY];
                foreach ($this->datagridValues as $key => $datagridValue) {
                    if (\in_array(needle: $key, haystack: $orderKeys)) {
                        $parameters[$key] = $datagridValue;
                    }
                }
            }

            // always force the parent value
            if ($this->isChild()) {
                $parentAssociationMapping = $this->getParentAssociationMapping();
                if (null !== $parentAssociationMapping) {
                    $name = str_replace(search: '.', replace: '__', subject: $parentAssociationMapping);
                    $parameters[$name] = ['value' => RequestParameter::get(request: $this->getRequest(), key: $this->getParent()->getIdParameter())];
                }
            }
        }

        if (
            !isset($parameters[DatagridInterface::PER_PAGE])
            || !\is_int(value: $parameters[DatagridInterface::PER_PAGE])
            || !$this->determinedPerPageValue(perPage: $parameters[DatagridInterface::PER_PAGE])
        ) {
            $parameters[DatagridInterface::PER_PAGE] = $this->getMaxPerPage();
        }

        $parameters = $this->configureFilterParameters(parameters: $parameters);

        foreach ($this->getExtensions() as $extension) {
            $parameters = $extension->configureFilterParameters(admin: $this, parameters: $parameters);
        }

        return $parameters;
    }

    /**
     * Returns the name of the parent related field, so the field can be use to set the default
     * value (ie the parent object) or to filter the object.
     *
     * @throws \LogicException
     */
    final public function getParentAssociationMapping(): ?string
    {
        if (!$this->isChild()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no parent.', static::class));
        }

        $parent = $this->getParent()->getCode();

        return $this->parentAssociationMapping[$parent];
    }

    final public function getBaseRoutePattern(): string
    {
        if (null !== $this->cachedBaseRoutePattern) {
            return $this->cachedBaseRoutePattern;
        }

        if ($this->isChild()) { // the admin class is a child, prefix it with the parent route pattern
            $baseRoutePattern = $this->baseRoutePattern;
            if (null === $baseRoutePattern) {
                preg_match(pattern: self::CLASS_REGEX, subject: (string) $this->class, matches: $matches);

                if (!$matches) {
                    throw new \LogicException(message: sprintf('Please define a default `baseRoutePattern` value for the admin class `%s`', static::class));
                }
                $baseRoutePattern = $this->urlize(word: $matches[5], sep: '-');
            }

            $this->cachedBaseRoutePattern = sprintf(
                '%s/%s/%s',
                $this->getParent()->getBaseRoutePattern(),
                $this->getParent()->getRouterIdParameter(),
                $baseRoutePattern
            );
        } elseif (null !== $this->baseRoutePattern) {
            $this->cachedBaseRoutePattern = $this->baseRoutePattern;
        } else {
            preg_match(pattern: self::CLASS_REGEX, subject: (string) $this->class, matches: $matches);

            if (!$matches) {
                throw new \LogicException(message: sprintf('Please define a default `baseRoutePattern` value for the admin class `%s`', static::class));
            }

            $this->cachedBaseRoutePattern = sprintf(
                '/%s%s/%s',
                '' === $matches[1] ? '' : $this->urlize(word: $matches[1], sep: '-') . '/',
                $this->urlize(word: $matches[3], sep: '-'),
                $this->urlize(word: $matches[5], sep: '-')
            );
        }

        return $this->cachedBaseRoutePattern;
    }

    /**
     * Returns the baseRouteName used to generate the routing information.
     *
     * @return string the baseRouteName used to generate the routing information
     */
    final public function getBaseRouteName(): string
    {
        if (null !== $this->cachedBaseRouteName) {
            return $this->cachedBaseRouteName;
        }

        if ($this->isChild()) { // the admin class is a child, prefix it with the parent route name
            $baseRouteName = $this->baseRouteName;
            if (null === $baseRouteName) {
                preg_match(pattern: self::CLASS_REGEX, subject: (string) $this->class, matches: $matches);

                if (!$matches) {
                    throw new \LogicException(message: sprintf('Cannot automatically determine base route name, please define a default `baseRouteName` value for the admin class `%s`', static::class));
                }
                $baseRouteName = $this->urlize(word: $matches[5]);
            }

            $this->cachedBaseRouteName = sprintf(
                '%s_%s',
                $this->getParent()->getBaseRouteName(),
                $baseRouteName
            );
        } elseif (null !== $this->baseRouteName) {
            $this->cachedBaseRouteName = $this->baseRouteName;
        } else {
            preg_match(pattern: self::CLASS_REGEX, subject: (string) $this->class, matches: $matches);

            if (!$matches) {
                throw new \LogicException(message: sprintf('Cannot automatically determine base route name, please define a default `baseRouteName` value for the admin class `%s`', static::class));
            }

            $this->cachedBaseRouteName = sprintf(
                'admin_%s%s_%s',
                '' === $matches[1] ? '' : $this->urlize(word: $matches[1]) . '_',
                $this->urlize(word: $matches[3]),
                $this->urlize(word: $matches[5])
            );
        }

        return $this->cachedBaseRouteName;
    }

    /**
     * @return class-string<T>
     */
    final public function getClass(): string
    {
        if ($this->hasActiveSubClass()) {
            if ($this->hasParentFieldDescription()) {
                throw new \LogicException(message: 'Feature not implemented: an embedded admin cannot have subclass');
            }

            $subClass = $this->getRequest()->query->get(key: 'subclass');
            \assert(assertion: \is_string(value: $subClass));

            if (!$this->hasSubClass(name: $subClass)) {
                throw new \LogicException(message: sprintf('Subclass "%s" is not defined.', $subClass));
            }

            return $this->getSubClass(name: $subClass);
        }

        // Do not use `$this->hasSubject()` and `$this->getSubject()` here to avoid infinite loop.
        // `getSubject` uses `hasSubject()` which uses `getObject()` which uses `getClass()`.
        if (null !== $this->subject) {
            return ClassUtils::getClass(object: $this->subject);
        }

        return $this->class;
    }

    final public function getSubClasses(): array
    {
        return $this->subClasses;
    }

    final public function setSubClasses(array $subClasses): void
    {
        $this->subClasses = $subClasses;
    }

    final public function hasSubClass(string $name): bool
    {
        return isset($this->subClasses[$name]);
    }

    final public function hasActiveSubClass(): bool
    {
        if (\count(value: $this->subClasses) > 0 && $this->hasRequest()) {
            return \is_string(value: $this->getRequest()->query->get(key: 'subclass'));
        }

        return false;
    }

    final public function getActiveSubClass(): string
    {
        if (!$this->hasActiveSubClass()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no active subclass.', static::class));
        }

        return $this->getSubClass(name: $this->getActiveSubclassCode());
    }

    final public function getActiveSubclassCode(): string
    {
        if (!$this->hasActiveSubClass()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no active subclass.', static::class));
        }

        $subClass = (string) $this->getRequest()->query->get(key: 'subclass');

        if (!$this->hasSubClass(name: $subClass)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no active subclass.', static::class));
        }

        return $subClass;
    }

    public function getBatchActions(): array
    {
        $actions = [];

        if ($this->hasRoute(name: 'delete') && $this->hasAccess(action: 'delete')) {
            $actions['delete'] = [
                'label' => 'action_delete',
                'translation_domain' => 'SonataAdminBundle',
                'ask_confirmation' => true, // by default always true
            ];
        }

        $actions = $this->configureBatchActions(actions: $actions);

        foreach ($this->getExtensions() as $extension) {
            $actions = $extension->configureBatchActions(admin: $this, actions: $actions);
        }

        foreach ($actions as $name => &$action) {
            if (!\array_key_exists(key: 'label', array: $action)) {
                $action['label'] = $this->getTranslationLabel(label: $name, context: 'batch', type: 'label');
            }

            if (!\array_key_exists(key: 'translation_domain', array: $action)) {
                $action['translation_domain'] = $this->getTranslationDomain();
            }
        }

        return $actions;
    }

    final public function getRoutes(): RouteCollectionInterface
    {
        $routes = $this->buildRoutes();
        if (null === $routes) {
            throw new \LogicException(message: 'Cannot access routes during the building process.');
        }

        return $routes;
    }

    public function getRouterIdParameter(): string
    {
        return sprintf('{%s}', $this->getIdParameter());
    }

    public function getIdParameter(): string
    {
        $parameter = 'id';

        for ($i = 0; $i < $this->getChildDepth(); ++$i) {
            $parameter = sprintf('child%s', ucfirst(string: $parameter));
        }

        return $parameter;
    }

    final public function hasRoute(string $name): bool
    {
        return $this->getRouteGenerator()->hasAdminRoute(admin: $this, name: $name);
    }

    final public function isCurrentRoute(string $name, ?string $adminCode = null): bool
    {
        if (!$this->hasRequest()) {
            return false;
        }

        $request = $this->getRequest();
        $route = RequestParameter::get(request: $request, key: '_route');

        if (null !== $adminCode) {
            $pool = $this->getConfigurationPool();

            if ($pool->hasAdminByAdminCode(adminCode: $adminCode)) {
                $admin = $pool->getAdminByAdminCode(adminCode: $adminCode);
            } else {
                return false;
            }
        } else {
            $admin = $this;
        }

        return $admin->getRoutes()->getRouteName(name: $name) === $route;
    }

    final public function generateObjectUrl(string $name, object $object, array $parameters = [], int $referenceType = RoutingUrlGeneratorInterface::ABSOLUTE_PATH): string
    {
        $parameters[$this->getIdParameter()] = $this->getUrlSafeIdentifier(model: $object);

        return $this->generateUrl(name: $name, parameters: $parameters, referenceType: $referenceType);
    }

    final public function generateUrl(string $name, array $parameters = [], int $referenceType = RoutingUrlGeneratorInterface::ABSOLUTE_PATH): string
    {
        return $this->getRouteGenerator()->generateUrl(admin: $this, name: $name, parameters: $parameters, referenceType: $referenceType);
    }

    final public function generateMenuUrl(string $name, array $parameters = [], int $referenceType = RoutingUrlGeneratorInterface::ABSOLUTE_PATH): array
    {
        return $this->getRouteGenerator()->generateMenuUrl(admin: $this, name: $name, parameters: $parameters, referenceType: $referenceType);
    }

    public function getNewInstance(): object
    {
        $object = $this->createNewInstance();

        $this->appendParentObject(object: $object);
        $this->alterNewInstance(object: $object);

        foreach ($this->getExtensions() as $extension) {
            $extension->alterNewInstance(admin: $this, object: $object);
        }

        return $object;
    }

    final public function getFormBuilder(): FormBuilderInterface
    {
        $formBuilder = $this->getFormContractor()->getFormBuilder(
            name: $this->getUniqId(),
            formOptions: ['data_class' => $this->getClass()] + $this->getFormOptions(),
        );

        $this->defineFormBuilder(formBuilder: $formBuilder);

        return $formBuilder;
    }

    /**
     * This method is being called by the main admin class and the child class,
     * the getFormBuilder is only call by the main admin class.
     */
    final public function defineFormBuilder(FormBuilderInterface $formBuilder): void
    {
        if (!$this->hasSubject()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no subject.', static::class));
        }

        $mapper = new FormMapper(builder: $this->getFormContractor(), formBuilder: $formBuilder, admin: $this);

        $this->configureFormFields(form: $mapper);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureFormFields(form: $mapper);
        }
    }

    final public function attachAdminClass(FieldDescriptionInterface $fieldDescription): void
    {
        $pool = $this->getConfigurationPool();

        try {
            $admin = $pool->getAdminByFieldDescription(fieldDescription: $fieldDescription);
        } catch (AdminClassNotFoundException) {
            // Using a fieldDescription with no admin class for the target model is a valid case.
            // Since there is no easy way to check for this case, we catch the exception instead.
            return;
        }

        if ($this->hasRequest()) {
            $admin->setRequest(request: $this->getRequest());
        }

        $fieldDescription->setAssociationAdmin(associationAdmin: $admin);
    }

    /**
     * @param null|int|string $id
     *
     * @phpstan-return T|null
     */
    public function getObject($id): ?object
    {
        if (null === $id) {
            return null;
        }

        $object = $this->getModelManager()->find(class: $this->getClass(), id: $id);
        if (null === $object) {
            return null;
        }

        $this->alterObject(object: $object);
        foreach ($this->getExtensions() as $extension) {
            $extension->alterObject(admin: $this, object: $object);
        }

        return $object;
    }

    final public function getForm(): FormInterface
    {
        $form = $this->buildForm();
        if (null === $form) {
            throw new \LogicException(message: 'Cannot access form during the building process.');
        }

        return $form;
    }

    public function getList(): FieldDescriptionCollection
    {
        $list = $this->buildList();
        if (null === $list) {
            throw new \LogicException(message: 'Cannot access list during the building process.');
        }

        return $list;
    }

    public function createQuery(): ProxyQueryInterface
    {
        $query = $this->getModelManager()->createQuery(class: $this->getClass());

        $query = $this->configureQuery(query: $query);
        foreach ($this->getExtensions() as $extension) {
            $extension->configureQuery(admin: $this, query: $query);
        }

        return $query;
    }

    final public function getDatagrid(): DatagridInterface
    {
        $datagrid = $this->buildDatagrid();
        if (null === $datagrid) {
            throw new \LogicException(message: 'Cannot access datagrid during the building process.');
        }

        return $datagrid;
    }

    final public function getSideMenu(string $action, ?AdminInterface $childAdmin = null): ItemInterface
    {
        if ($this->isChild()) {
            return $this->getParent()->getSideMenu(action: $action, childAdmin: $this);
        }

        $menu = $this->buildTabMenu(action: $action, childAdmin: $childAdmin);
        if (null === $menu) {
            throw new \LogicException(message: 'Cannot access menu during the building process.');
        }

        return $menu;
    }

    final public function getRootCode(): string
    {
        return $this->getRoot()->getCode();
    }

    final public function getRoot(): AdminInterface
    {
        if (!$this->hasParentFieldDescription()) {
            return $this;
        }

        return $this->getParentFieldDescription()->getAdmin()->getRoot();
    }

    final public function getMaxPerPage(): int
    {
        $sortValues = $this->getDefaultSortValues();

        return $sortValues[DatagridInterface::PER_PAGE] ?? self::DEFAULT_LIST_PER_PAGE_RESULTS;
    }

    final public function setMaxPageLinks(int $maxPageLinks): void
    {
        $this->maxPageLinks = $maxPageLinks;
    }

    final public function getMaxPageLinks(): int
    {
        return $this->maxPageLinks;
    }

    final public function getFormGroups(): array
    {
        return $this->formGroups;
    }

    final public function setFormGroups(array $formGroups): void
    {
        $this->formGroups = $formGroups;
    }

    final public function removeFieldFromFormGroup(string $key): void
    {
        foreach ($this->formGroups as $name => $_formGroup) {
            unset($this->formGroups[$name]['fields'][$key]);

            if ([] === $this->formGroups[$name]['fields']) {
                unset($this->formGroups[$name]);
            }
        }
    }

    final public function reorderFormGroup(string $group, array $keys): void
    {
        $formGroups = $this->getFormGroups();
        $formGroups[$group]['fields'] = array_merge(array_flip(array: $keys), $formGroups[$group]['fields']);
        $this->setFormGroups(formGroups: $formGroups);
    }

    final public function getFormTabs(): array
    {
        return $this->formTabs;
    }

    final public function setFormTabs(array $formTabs): void
    {
        $this->formTabs = $formTabs;
    }

    final public function getShowTabs(): array
    {
        return $this->showTabs;
    }

    final public function setShowTabs(array $showTabs): void
    {
        $this->showTabs = $showTabs;
    }

    final public function getShowGroups(): array
    {
        return $this->showGroups;
    }

    final public function setShowGroups(array $showGroups): void
    {
        $this->showGroups = $showGroups;
    }

    final public function removeFieldFromShowGroup(string $key): void
    {
        foreach ($this->showGroups as $name => $_showGroup) {
            unset($this->showGroups[$name]['fields'][$key]);

            if ([] === $this->showGroups[$name]['fields']) {
                unset($this->showGroups[$name]);
            }
        }
    }

    final public function reorderShowGroup(string $group, array $keys): void
    {
        $showGroups = $this->getShowGroups();
        $showGroups[$group]['fields'] = array_merge(array_flip(array: $keys), $showGroups[$group]['fields']);
        $this->setShowGroups(showGroups: $showGroups);
    }

    final public function setParentFieldDescription(FieldDescriptionInterface $parentFieldDescription): void
    {
        $this->parentFieldDescription = $parentFieldDescription;
    }

    final public function getParentFieldDescription(): FieldDescriptionInterface
    {
        if (!$this->hasParentFieldDescription()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no parent field description.', static::class));
        }
        \assert(assertion: null !== $this->parentFieldDescription);

        return $this->parentFieldDescription;
    }

    final public function hasParentFieldDescription(): bool
    {
        return $this->parentFieldDescription instanceof FieldDescriptionInterface;
    }

    final public function setSubject(?object $subject): void
    {
        if (null !== $subject && !is_a(object_or_class: $subject, class: $this->getClass(), allow_string: true)) {
            throw new \LogicException(message: sprintf('Admin "%s" does not allow this subject: %s, use the one register with this admin class %s', static::class, $subject::class, $this->getClass()));
        }

        $this->subject = $subject;
    }

    final public function getSubject(): object
    {
        if (!$this->hasSubject()) {
            throw new \LogicException(message: sprintf('Admin "%s" has no subject.', static::class));
        }
        \assert(assertion: null !== $this->subject);

        return $this->subject;
    }

    final public function hasSubject(): bool
    {
        if (null === $this->subject && $this->hasRequest() && !$this->hasParentFieldDescription()) {
            $id = RequestParameter::get(request: $this->getRequest(), key: $this->getIdParameter());

            if (null !== $id) {
                $this->subject = $this->getObject(id: $id);
            }
        }

        return null !== $this->subject;
    }

    final public function getFormFieldDescriptions(): array
    {
        $this->buildForm();

        return $this->formFieldDescriptions;
    }

    final public function getFormFieldDescription(string $name): FieldDescriptionInterface
    {
        $this->buildForm();

        if (!$this->hasFormFieldDescription(name: $name)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no form field description for the field %s.', static::class, $name));
        }

        return $this->formFieldDescriptions[$name];
    }

    /**
     * Returns true if the admin has a FieldDescription with the given $name.
     */
    final public function hasFormFieldDescription(string $name): bool
    {
        $this->buildForm();

        return \array_key_exists(key: $name, array: $this->formFieldDescriptions);
    }

    final public function addFormFieldDescription(string $name, FieldDescriptionInterface $fieldDescription): void
    {
        $this->formFieldDescriptions[$name] = $fieldDescription;
    }

    /**
     * remove a FieldDescription.
     */
    final public function removeFormFieldDescription(string $name): void
    {
        unset($this->formFieldDescriptions[$name]);
    }

    /**
     * build and return the collection of form FieldDescription.
     *
     * @return FieldDescriptionInterface[] collection of form FieldDescription
     */
    final public function getShowFieldDescriptions(): array
    {
        $this->buildShow();

        return $this->showFieldDescriptions;
    }

    /**
     * Returns the form FieldDescription with the given $name.
     */
    final public function getShowFieldDescription(string $name): FieldDescriptionInterface
    {
        $this->buildShow();

        if (!$this->hasShowFieldDescription(name: $name)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no show field description for the field %s.', static::class, $name));
        }

        return $this->showFieldDescriptions[$name];
    }

    final public function hasShowFieldDescription(string $name): bool
    {
        $this->buildShow();

        return \array_key_exists(key: $name, array: $this->showFieldDescriptions);
    }

    final public function addShowFieldDescription(string $name, FieldDescriptionInterface $fieldDescription): void
    {
        $this->showFieldDescriptions[$name] = $fieldDescription;
    }

    final public function removeShowFieldDescription(string $name): void
    {
        unset($this->showFieldDescriptions[$name]);
    }

    final public function getListFieldDescriptions(): array
    {
        $this->buildList();

        return $this->listFieldDescriptions;
    }

    final public function getListFieldDescription(string $name): FieldDescriptionInterface
    {
        $this->buildList();

        if (!$this->hasListFieldDescription(name: $name)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no list field description for %s.', static::class, $name));
        }

        return $this->listFieldDescriptions[$name];
    }

    final public function hasListFieldDescription(string $name): bool
    {
        $this->buildList();

        return \array_key_exists(key: $name, array: $this->listFieldDescriptions);
    }

    final public function addListFieldDescription(string $name, FieldDescriptionInterface $fieldDescription): void
    {
        $this->listFieldDescriptions[$name] = $fieldDescription;
    }

    final public function removeListFieldDescription(string $name): void
    {
        unset($this->listFieldDescriptions[$name]);
    }

    final public function getFilterFieldDescription(string $name): FieldDescriptionInterface
    {
        $this->buildDatagrid();

        if (!$this->hasFilterFieldDescription(name: $name)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no filter field description for the field %s.', static::class, $name));
        }

        return $this->filterFieldDescriptions[$name];
    }

    final public function hasFilterFieldDescription(string $name): bool
    {
        $this->buildDatagrid();

        return \array_key_exists(key: $name, array: $this->filterFieldDescriptions);
    }

    final public function addFilterFieldDescription(string $name, FieldDescriptionInterface $fieldDescription): void
    {
        $this->filterFieldDescriptions[$name] = $fieldDescription;
    }

    final public function removeFilterFieldDescription(string $name): void
    {
        unset($this->filterFieldDescriptions[$name]);
    }

    final public function getFilterFieldDescriptions(): array
    {
        $this->buildDatagrid();

        return $this->filterFieldDescriptions;
    }

    final public function addChild(AdminInterface $child, string $field): void
    {
        $parentAdmin = $this;
        while ($parentAdmin->isChild() && $parentAdmin->getCode() !== $child->getCode()) {
            $parentAdmin = $parentAdmin->getParent();
        }

        if ($parentAdmin->getCode() === $child->getCode()) {
            throw new \LogicException(message: sprintf('Circular reference detected! The child admin `%s` is already in the parent tree of the `%s` admin.', $child->getCode(), $this->getCode()));
        }

        $this->children[$child->getCode()] = $child;

        $child->setParent(parent: $this, parentAssociationMapping: $field);
    }

    final public function hasChild(string $code): bool
    {
        return isset($this->children[$code]);
    }

    final public function getChildren(): array
    {
        return $this->children;
    }

    final public function getChild(string $code): AdminInterface
    {
        if (!$this->hasChild(code: $code)) {
            throw new \LogicException(message: sprintf('Admin "%s" has no child for the code %s.', static::class, $code));
        }

        return $this->getChildren()[$code];
    }

    final public function setParent(AdminInterface $parent, string $parentAssociationMapping): void
    {
        $this->parent = $parent;
        $this->parentAssociationMapping[$parent->getCode()] = $parentAssociationMapping;
    }

    final public function getParent(): AdminInterface
    {
        if (null === $this->parent) {
            throw new \LogicException(message: sprintf('Admin "%s" has no parent.', static::class));
        }

        return $this->parent;
    }

    final public function getRootAncestor(): AdminInterface
    {
        $parent = $this;

        while ($parent->isChild()) {
            $parent = $parent->getParent();
        }

        return $parent;
    }

    final public function getChildDepth(): int
    {
        $parent = $this;
        $depth = 0;

        while ($parent->isChild()) {
            $parent = $parent->getParent();
            ++$depth;
        }

        return $depth;
    }

    final public function getCurrentLeafChildAdmin(): ?AdminInterface
    {
        $child = $this->getCurrentChildAdmin();

        if (null === $child) {
            return null;
        }

        for ($c = $child; null !== $c; $c = $child->getCurrentChildAdmin()) {
            $child = $c;
        }

        return $child;
    }

    final public function isChild(): bool
    {
        return $this->parent instanceof AdminInterface;
    }

    /**
     * Returns true if the admin has children, false otherwise.
     */
    final public function hasChildren(): bool
    {
        return \count(value: $this->children) > 0;
    }

    final public function setUniqId(string $uniqId): void
    {
        $this->uniqId = $uniqId;
    }

    final public function getUniqId(): string
    {
        $this->uniqId ??= sprintf('s%s', uniqid());

        return $this->uniqId;
    }

    final public function getClassnameLabel(): string
    {
        if (null === $this->classnameLabel) {
            throw new \LogicException(message: sprintf('Admin "%s" has no classname label. Did you forgot to initialize the admin ?', static::class));
        }

        return $this->classnameLabel;
    }

    public function getPersistentParameters(): array
    {
        $parameters = $this->configurePersistentParameters();
        foreach ($this->getExtensions() as $extension) {
            $parameters = $extension->configurePersistentParameters(admin: $this, parameters: $parameters);
        }

        return $parameters;
    }

    final public function getPersistentParameter(string $name, $default = null)
    {
        $parameters = $this->getPersistentParameters();

        return $parameters[$name] ?? $default;
    }

    final public function setCurrentChild(bool $currentChild): void
    {
        $this->currentChild = $currentChild;
    }

    final public function isCurrentChild(): bool
    {
        return $this->currentChild;
    }

    final public function getCurrentChildAdmin(): ?AdminInterface
    {
        foreach ($this->getChildren() as $child) {
            if ($child->isCurrentChild()) {
                return $child;
            }
        }

        return null;
    }

    final public function setTranslationDomain(string $translationDomain): void
    {
        $this->translationDomain = $translationDomain;
    }

    final public function getTranslationDomain(): string
    {
        return $this->translationDomain;
    }

    final public function getTranslationLabel(string $label, string $context = '', string $type = ''): string
    {
        return $this->getLabelTranslatorStrategy()->getLabel(label: $label, context: $context, type: $type);
    }

    final public function setRequest(Request $request): void
    {
        $this->request = $request;

        foreach ($this->getChildren() as $children) {
            $children->setRequest(request: $request);
        }
    }

    final public function getRequest(): Request
    {
        if (null === $this->request) {
            throw new \LogicException(message: 'The Request object has not been set');
        }

        return $this->request;
    }

    final public function hasRequest(): bool
    {
        return null !== $this->request;
    }

    final public function getBaseCodeRoute(): string
    {
        if ($this->isChild()) {
            return $this->getParent()->getBaseCodeRoute() . '|' . $this->getCode();
        }

        return $this->getCode();
    }

    public function getObjectIdentifier()
    {
        return $this->getCode();
    }

    public function showIn(string $context): bool
    {
        return $this->isGranted(name: $this->getPermissionsShow(context: $context));
    }

    final public function createObjectSecurity(object $object): void
    {
        $this->getSecurityHandler()->createObjectSecurity(admin: $this, object: $object);
    }

    final public function isGranted($name, ?object $object = null): bool
    {
        $objectRef = null !== $object ? sprintf('/%s#%s', spl_object_hash(object: $object), $this->id(model: $object) ?? '') : '';
        $key = md5(string: json_encode(value: $name) . $objectRef);

        if (!\array_key_exists(key: $key, array: $this->cacheIsGranted)) {
            $this->cacheIsGranted[$key] = $this->getSecurityHandler()->isGranted(admin: $this, attributes: $name, object: $object ?? $this);
        }

        return $this->cacheIsGranted[$key];
    }

    final public function getUrlSafeIdentifier(object $model): ?string
    {
        return $this->getModelManager()->getUrlSafeIdentifier(model: $model);
    }

    final public function getNormalizedIdentifier(object $model): ?string
    {
        return $this->getModelManager()->getNormalizedIdentifier(model: $model);
    }

    public function id(object $model): ?string
    {
        return $this->getNormalizedIdentifier(model: $model);
    }

    final public function getShow(): FieldDescriptionCollection
    {
        $show = $this->buildShow();
        if (null === $show) {
            throw new \LogicException(message: 'Cannot access show during the building process.');
        }

        return $show;
    }

    final public function setFormTheme(array $formTheme): void
    {
        $this->formTheme = $formTheme;
    }

    final public function getFormTheme(): array
    {
        return $this->formTheme;
    }

    final public function setFilterTheme(array $filterTheme): void
    {
        $this->filterTheme = $filterTheme;
    }

    final public function getFilterTheme(): array
    {
        return $this->filterTheme;
    }

    final public function addExtension(AdminExtensionInterface $extension): void
    {
        $this->extensions[] = $extension;
    }

    final public function getExtensions(): array
    {
        return $this->extensions;
    }

    public function toString(object $object): string
    {
        if (method_exists(object_or_class: $object, method: '__toString') && null !== $object->__toString()) {
            return $object->__toString();
        }

        return sprintf('%s:%s', ClassUtils::getClass(object: $object), spl_object_hash(object: $object));
    }

    final public function supportsPreviewMode(): bool
    {
        return $this->supportsPreviewMode;
    }

    /**
     * Returns predefined per page options.
     *
     * @return list<int>
     */
    public function getPerPageOptions(): array
    {
        $perPageOptions = self::DEFAULT_LIST_PER_PAGE_OPTIONS;
        $perPageOptions[] = $this->getMaxPerPage();

        $perPageOptions = array_unique(array: $perPageOptions);
        sort(array: $perPageOptions);

        return $perPageOptions;
    }

    /**
     * Returns true if the per page value is allowed, false otherwise.
     */
    final public function determinedPerPageValue(int $perPage): bool
    {
        return \in_array(needle: $perPage, haystack: $this->getPerPageOptions(), strict: true);
    }

    final public function isAclEnabled(): bool
    {
        return $this->getSecurityHandler() instanceof AclSecurityHandlerInterface;
    }

    public function getObjectMetadata(object $object): MetadataInterface
    {
        return new Metadata(title: $this->toString(object: $object));
    }

    final public function setListMode(string $mode): void
    {
        $this->getRequest()->getSession()->set(name: sprintf('%s.list_mode', $this->getCode()), value: $mode);
    }

    final public function getListMode(): string
    {
        if (!$this->hasRequest() || !$this->getRequest()->hasSession()) {
            return 'list';
        }

        return $this->getRequest()->getSession()->get(name: sprintf('%s.list_mode', $this->getCode()), default: 'list');
    }

    final public function checkAccess(string $action, ?object $object = null): void
    {
        $access = $this->getAccess();

        if (!\array_key_exists(key: $action, array: $access)) {
            throw new \InvalidArgumentException(message: sprintf('Action "%s" could not be found in access mapping. Please make sure your action is defined into your admin class accessMapping property.', $action));
        }

        if (!\is_array(value: $access[$action])) {
            $access[$action] = [$access[$action]];
        }

        foreach ($access[$action] as $role) {
            if (false === $this->isGranted(name: $role, object: $object)) {
                throw new AccessDeniedException(message: sprintf('Access Denied to the action %s and role %s', $action, $role));
            }
        }
    }

    final public function hasAccess(string $action, ?object $object = null): bool
    {
        $access = $this->getAccess();

        if (!\array_key_exists(key: $action, array: $access)) {
            return false;
        }

        if (!\is_array(value: $access[$action])) {
            $access[$action] = [$access[$action]];
        }

        foreach ($access[$action] as $role) {
            if (false === $this->isGranted(name: $role, object: $object)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @phpstan-param T|null $object
     *
     * @return array<string, array<string, mixed>>
     */
    final public function getActionButtons(string $action, ?object $object = null): array
    {
        // nothing to do for non-internal actions
        if (!isset(self::INTERNAL_ACTIONS[$action])) {
            return [];
        }

        $actionBit = self::INTERNAL_ACTIONS[$action];

        $buttonList = [];

        if (0 !== (self::MASK_OF_ACTION_CREATE & $actionBit)
            && $this->hasRoute(name: 'create')
            && $this->hasAccess(action: 'create')
        ) {
            $buttonList['create'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_create'),
            ];
        }

        $canAccessObject = 0 !== (self::MASK_OF_ACTIONS_USING_OBJECT & $actionBit)
            && null !== $object
            && null !== $this->id(model: $object);

        if ($canAccessObject
            && 0 !== (self::MASK_OF_ACTION_EDIT & $actionBit)
            && $this->hasRoute(name: 'edit')
            && $this->hasAccess(action: 'edit', object: $object)
        ) {
            $buttonList['edit'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_edit'),
            ];
        }

        if ($canAccessObject
            && 0 !== (self::MASK_OF_ACTION_HISTORY & $actionBit)
            && $this->hasRoute(name: 'history')
            && $this->hasAccess(action: 'history', object: $object)
        ) {
            $buttonList['history'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_history'),
            ];
        }

        if ($canAccessObject
            && 0 !== (self::MASK_OF_ACTION_ACL & $actionBit)
            && $this->isAclEnabled()
            && $this->hasRoute(name: 'acl')
            && $this->hasAccess(action: 'acl', object: $object)
        ) {
            $buttonList['acl'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_acl'),
            ];
        }

        if ($canAccessObject
            && 0 !== (self::MASK_OF_ACTION_SHOW & $actionBit)
            && $this->hasRoute(name: 'show')
            && $this->hasAccess(action: 'show', object: $object)
            && \count(value: $this->getShow()) > 0
        ) {
            $buttonList['show'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_show'),
            ];
        }

        if (0 !== (self::MASK_OF_ACTION_LIST & $actionBit)
            && $this->hasRoute(name: 'list')
            && $this->hasAccess(action: 'list')
        ) {
            $buttonList['list'] = [
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'button_list'),
            ];
        }

        $buttonList = $this->configureActionButtons(buttonList: $buttonList, action: $action, object: $object);

        foreach ($this->getExtensions() as $extension) {
            $buttonList = $extension->configureActionButtons(admin: $this, list: $buttonList, action: $action, object: $object);
        }

        return $buttonList;
    }

    /**
     * Get the list of actions that can be accessed directly from the dashboard.
     *
     * @return array<string, array<string, mixed>>
     */
    final public function getDashboardActions(): array
    {
        $actions = [];

        if ($this->hasRoute(name: 'create') && $this->hasAccess(action: 'create')) {
            $actions['create'] = [
                'label' => 'link_add',
                'translation_domain' => 'SonataAdminBundle',
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'action_create'),
                'url' => $this->generateUrl(name: 'create'),
                'icon' => 'fas fa-plus-circle',
            ];
        }

        if ($this->hasRoute(name: 'list') && $this->hasAccess(action: 'list')) {
            $actions['list'] = [
                'label' => 'link_list',
                'translation_domain' => 'SonataAdminBundle',
                'url' => $this->generateUrl(name: 'list'),
                'icon' => 'fas fa-list',
            ];
        }

        $actions = $this->configureDashboardActions(actions: $actions);

        foreach ($this->getExtensions() as $extension) {
            $actions = $extension->configureDashboardActions(admin: $this, actions: $actions);
        }

        return $actions;
    }

    final public function createFieldDescription(string $propertyName, array $options = []): FieldDescriptionInterface
    {
        $fieldDescriptionFactory = $this->getFieldDescriptionFactory();

        $fieldDescription = $fieldDescriptionFactory->create(class: $this->getClass(), name: $propertyName, options: $options);

        $fieldDescription->setAdmin(admin: $this);

        return $fieldDescription;
    }

    /**
     * Hook to run after initialization.
     */
    protected function configure(): void {}

    /**
     * @param null|class-string<T> $class
     *
     * @phpstan-return T
     */
    protected function createNewInstance(?string $class = null): object
    {
        $class ??= $this->getClass();
        $reflection = new \ReflectionClass(objectOrClass: $class);
        if ($reflection->isAbstract()) {
            throw new AbstractClassException(class: $class);
        }

        $constructor = $reflection->getConstructor();
        if ($constructor && (!$constructor->isPublic() || $constructor->getNumberOfRequiredParameters() > 0)) {
            return $reflection->newInstanceWithoutConstructor();
        }

        return new $class();
    }

    /**
     * @phpstan-param T $object
     */
    protected function alterNewInstance(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function alterObject(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function preValidate(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function preUpdate(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function postUpdate(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function prePersist(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function postPersist(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function preRemove(object $object): void {}

    /**
     * @phpstan-param T $object
     */
    protected function postRemove(object $object): void {}

    /**
     * @return array<string, mixed>
     */
    protected function configurePersistentParameters(): array
    {
        return [];
    }

    /**
     * @return string[]
     */
    protected function configureExportFields(): array
    {
        return $this->getModelManager()->getExportFields(class: $this->getClass());
    }

    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        return $query;
    }

    /**
     * urlize the given word.
     *
     * @param string $sep the separator
     */
    final protected function urlize(string $word, string $sep = '_'): string
    {
        return strtolower(string: preg_replace(pattern: '/[^a-z0-9_]/i', replacement: $sep . '$1', subject: $word) ?? '');
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    protected function configureFilterParameters(array $parameters): array
    {
        return $parameters;
    }

    /**
     * Returns a list of default sort values.
     *
     * @phpstan-return array{
     *     _page?: int,
     *     _per_page?: int,
     *     _sort_by?: string,
     *     _sort_order?: string
     * }
     */
    final protected function getDefaultSortValues(): array
    {
        $defaultSortValues = [DatagridInterface::PAGE => 1, DatagridInterface::PER_PAGE => self::DEFAULT_LIST_PER_PAGE_RESULTS];

        $this->configureDefaultSortValues(sortValues: $defaultSortValues);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureDefaultSortValues(admin: $this, sortValues: $defaultSortValues);
        }

        return $defaultSortValues;
    }

    /**
     * Returns a list of default filters.
     *
     * @return array<string, array<string, mixed>>
     */
    final protected function getDefaultFilterValues(): array
    {
        $defaultFilterValues = [];

        $this->configureDefaultFilterValues(filterValues: $defaultFilterValues);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureDefaultFilterValues(admin: $this, filterValues: $defaultFilterValues);
        }

        return $defaultFilterValues;
    }

    /**
     * @return array<string, mixed>
     */
    final protected function getFormOptions(): array
    {
        $formOptions = [];

        $this->configureFormOptions(formOptions: $formOptions);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureFormOptions(admin: $this, formOptions: $formOptions);
        }

        return $formOptions;
    }

    /**
     * @phpstan-param FormMapper<T> $form
     */
    protected function configureFormFields(FormMapper $form): void {}

    /**
     * @phpstan-param ListMapper<T> $list
     */
    protected function configureListFields(ListMapper $list): void {}

    /**
     * @phpstan-param DatagridMapper<T> $filter
     */
    protected function configureDatagridFilters(DatagridMapper $filter): void {}

    /**
     * @phpstan-param ShowMapper<T> $show
     */
    protected function configureShowFields(ShowMapper $show): void {}

    protected function configureRoutes(RouteCollectionInterface $collection): void {}

    /**
     * @param array<string, array<string, mixed>> $buttonList
     *
     * @phpstan-param T|null $object
     *
     * @return array<string, array<string, mixed>>
     */
    protected function configureActionButtons(array $buttonList, string $action, ?object $object = null): array
    {
        return $buttonList;
    }

    /**
     * @param array<string, array<string, mixed>> $actions
     *
     * @return array<string, array<string, mixed>>
     */
    protected function configureDashboardActions(array $actions): array
    {
        return $actions;
    }

    /**
     * Allows you to customize batch actions.
     *
     * @param array<string, array<string, mixed>> $actions
     *
     * @return array<string, array<string, mixed>>
     */
    protected function configureBatchActions(array $actions): array
    {
        return $actions;
    }

    /**
     * Configures the tab menu in your admin.
     *
     * @phpstan-param AdminInterface<object>|null $childAdmin
     */
    protected function configureTabMenu(ItemInterface $menu, string $action, ?AdminInterface $childAdmin = null): void {}

    /**
     * Gets the subclass corresponding to the given name.
     *
     * @phpstan-return class-string<T>
     */
    protected function getSubClass(string $name): string
    {
        if ($this->hasSubClass(name: $name)) {
            return $this->subClasses[$name];
        }

        throw new \LogicException(message: sprintf('Unable to find the subclass `%s` for admin `%s`', $name, static::class));
    }

    /**
     * Return list routes with permissions name.
     *
     * @return array<string, string|string[]>
     */
    final protected function getAccess(): array
    {
        $access = array_merge([
            'acl' => AdminPermissionMap::PERMISSION_MASTER,
            'export' => AdminPermissionMap::PERMISSION_EXPORT,
            'historyCompareRevisions' => AdminPermissionMap::PERMISSION_HISTORY,
            'historyViewRevision' => AdminPermissionMap::PERMISSION_HISTORY,
            'history' => AdminPermissionMap::PERMISSION_HISTORY,
            'edit' => AdminPermissionMap::PERMISSION_EDIT,
            'show' => AdminPermissionMap::PERMISSION_VIEW,
            'create' => AdminPermissionMap::PERMISSION_CREATE,
            'delete' => AdminPermissionMap::PERMISSION_DELETE,
            'batchDelete' => AdminPermissionMap::PERMISSION_DELETE,
            'list' => AdminPermissionMap::PERMISSION_LIST,
        ], $this->getAccessMapping());

        foreach ($this->getExtensions() as $extension) {
            $access = array_merge($access, $extension->getAccessMapping(admin: $this));
        }

        return $access;
    }

    /**
     * @return array<string, string|string[]> [action1 => requiredRole1, action2 => [requiredRole2, requiredRole3]]
     */
    protected function getAccessMapping(): array
    {
        return [];
    }

    /**
     * Return the list of permissions the user should have in order to display the admin.
     *
     * @return string[]
     */
    protected function getPermissionsShow(string $context): array
    {
        return ['LIST'];
    }

    /**
     * Configures a list of default filters.
     *
     * @param array<string, array<string, mixed>> $filterValues
     */
    protected function configureDefaultFilterValues(array &$filterValues): void {}

    /**
     * Configures a list of form options.
     *
     * @param array<string, mixed> $formOptions
     */
    protected function configureFormOptions(array &$formOptions): void {}

    /**
     * Configures a list of default sort values.
     *
     * Example:
     *   $sortValues[DatagridInterface::SORT_BY] = 'foo'
     *   $sortValues[DatagridInterface::SORT_ORDER] = 'DESC'
     *
     * @param array<string, int|string> $sortValues
     *
     * @phpstan-param array{
     *     _page?: int,
     *     _per_page?: int,
     *     _sort_by?: string,
     *     _sort_order?: string
     * } $sortValues
     */
    protected function configureDefaultSortValues(array &$sortValues): void {}

    /**
     * Set the parent object, if any, to the provided object.
     *
     * @phpstan-param T $object
     */
    final protected function appendParentObject(object $object): void
    {
        if ($this->isChild()) {
            $parentAssociationMapping = $this->getParentAssociationMapping();

            if (null !== $parentAssociationMapping) {
                $parentAdmin = $this->getParent();
                $parentObject = $parentAdmin->getObject(id: RequestParameter::get(request: $this->getRequest(), key: $parentAdmin->getIdParameter()));

                if (null !== $parentObject) {
                    $propertyAccessor = PropertyAccess::createPropertyAccessor();
                    $value = $propertyAccessor->getValue(objectOrArray: $object, propertyPath: $parentAssociationMapping);

                    if (\is_array(value: $value) || $value instanceof \ArrayAccess) {
                        $value[] = $parentObject;
                        $propertyAccessor->setValue(objectOrArray: $object, propertyPath: $parentAssociationMapping, value: $value);
                    } else {
                        $propertyAccessor->setValue(objectOrArray: $object, propertyPath: $parentAssociationMapping, value: $parentObject);
                    }
                }

                return;
            }
        }

        if ($this->hasParentFieldDescription()) {
            $parentAdmin = $this->getParentFieldDescription()->getAdmin();
            $parentObject = $parentAdmin->getObject(id: RequestParameter::get(request: $this->getRequest(), key: $parentAdmin->getIdParameter()));

            if (null !== $parentObject) {
                ObjectManipulator::setObject(instance: $object, object: $parentObject, parentFieldDescription: $this->getParentFieldDescription());
            }
        }
    }

    /**
     * @return null|DatagridInterface<ProxyQueryInterface<object>>
     */
    private function buildDatagrid(): ?DatagridInterface
    {
        if ($this->loaded['datagrid']) {
            return $this->datagrid;
        }

        $this->loaded['datagrid'] = true;

        $filterParameters = $this->getFilterParameters();

        // transform DatagridInterface::SORT_BY filter parameter from a string to a FieldDescriptionInterface for the datagrid.
        if (isset($filterParameters[DatagridInterface::SORT_BY]) && \is_string(value: $filterParameters[DatagridInterface::SORT_BY])) {
            if ($this->hasListFieldDescription(name: $filterParameters[DatagridInterface::SORT_BY])) {
                $filterParameters[DatagridInterface::SORT_BY] = $this->getListFieldDescription(name: $filterParameters[DatagridInterface::SORT_BY]);
            } else {
                $filterParameters[DatagridInterface::SORT_BY] = $this->createFieldDescription(
                    propertyName: $filterParameters[DatagridInterface::SORT_BY]
                );

                $this->getListBuilder()->buildField(type: null, fieldDescription: $filterParameters[DatagridInterface::SORT_BY]);
            }
        }

        // initialize the datagrid
        $this->datagrid = $this->getDatagridBuilder()->getBaseDatagrid(admin: $this, values: $filterParameters);

        $this->datagrid->getPager()->setMaxPageLinks(maxPageLinks: $this->getMaxPageLinks());

        $mapper = new DatagridMapper(builder: $this->getDatagridBuilder(), datagrid: $this->datagrid, admin: $this);

        // build the datagrid filter
        $this->configureDatagridFilters(filter: $mapper);

        // ok, try to limit to add parent filter
        if ($this->isChild()) {
            $parentAssociationMapping = $this->getParentAssociationMapping();

            if (null !== $parentAssociationMapping && !$mapper->has(key: $parentAssociationMapping)) {
                $mapper->add(name: $parentAssociationMapping, type: null, filterOptions: [
                    'show_filter' => false,
                    'label' => false,
                    'field_type' => ModelHiddenType::class,
                    'field_options' => [
                        'model_manager' => $this->getModelManager(),
                    ],
                    'operator_type' => HiddenType::class,
                ], fieldDescriptionOptions: [
                    'admin_code' => $this->getParent()->getCode(),
                ]);
            }
        }

        foreach ($this->getExtensions() as $extension) {
            $extension->configureDatagridFilters(filter: $mapper);
        }

        return $this->datagrid;
    }

    /**
     * @return null|FieldDescriptionCollection<FieldDescriptionInterface>
     */
    private function buildShow(): ?FieldDescriptionCollection
    {
        if ($this->loaded['show']) {
            return $this->show;
        }

        $this->loaded['show'] = true;

        $this->show = $this->getShowBuilder()->getBaseList();
        $mapper = new ShowMapper(builder: $this->getShowBuilder(), list: $this->show, admin: $this);

        $this->configureShowFields(show: $mapper);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureShowFields(show: $mapper);
        }

        return $this->show;
    }

    /**
     * @return null|FieldDescriptionCollection<FieldDescriptionInterface>
     */
    private function buildList(): ?FieldDescriptionCollection
    {
        if ($this->loaded['list']) {
            return $this->list;
        }

        $this->loaded['list'] = true;

        $this->list = $this->getListBuilder()->getBaseList();
        $mapper = new ListMapper(builder: $this->getListBuilder(), list: $this->list, admin: $this);

        if (\count(value: $this->getBatchActions()) > 0 && $this->hasRequest() && !$this->getRequest()->isXmlHttpRequest()) {
            $mapper->add(name: ListMapper::NAME_BATCH, type: ListMapper::TYPE_BATCH, fieldDescriptionOptions: [
                'label' => 'batch',
                'sortable' => false,
                'virtual_field' => true,
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'batch'),
            ]);
        }

        $this->configureListFields(list: $mapper);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureListFields(list: $mapper);
        }

        if ($this->hasRequest() && $this->getRequest()->isXmlHttpRequest()) {
            $mapper->add(name: ListMapper::NAME_SELECT, type: ListMapper::TYPE_SELECT, fieldDescriptionOptions: [
                'label' => false,
                'sortable' => false,
                'virtual_field' => false,
                'template' => $this->getTemplateRegistry()->getTemplate(name: 'select'),
            ]);
        }

        return $this->list;
    }

    private function buildForm(): ?FormInterface
    {
        if ($this->loaded['form']) {
            return $this->form;
        }

        $this->loaded['form'] = true;

        $formBuilder = $this->getFormBuilder();
        $formBuilder->addEventListener(eventName: FormEvents::POST_SUBMIT, listener: function (FormEvent $event): void {
            /** @phpstan-var T $data */
            $data = $event->getData();
            $this->preValidate(object: $data);
        }, priority: 100);

        $this->form = $formBuilder->getForm();

        return $this->form;
    }

    private function buildRoutes(): ?RouteCollectionInterface
    {
        if ($this->loaded['routes']) {
            return $this->routes;
        }

        $this->loaded['routes'] = true;

        $routes = new RouteCollection(
            baseCodeRoute: $this->getBaseCodeRoute(),
            baseRouteName: $this->getBaseRouteName(),
            baseRoutePattern: $this->getBaseRoutePattern(),
            baseControllerName: $this->getBaseControllerName()
        );

        $this->getRouteBuilder()->build(admin: $this, collection: $routes);

        $this->configureRoutes(collection: $routes);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureRoutes(admin: $this, collection: $routes);
        }

        $this->routes = $routes;

        return $this->routes;
    }

    /**
     * @phpstan-param AdminInterface<object>|null $childAdmin
     */
    private function buildTabMenu(string $action, ?AdminInterface $childAdmin = null): ?ItemInterface
    {
        if ($this->loaded['tab_menu']) {
            return $this->menu;
        }

        $this->loaded['tab_menu'] = true;

        $menu = $this->getMenuFactory()->createItem(name: 'root');
        $menu->setChildrenAttribute(name: 'class', value: 'nav navbar-nav');
        $menu->setExtra(name: 'translation_domain', value: $this->getTranslationDomain());

        $this->configureTabMenu(menu: $menu, action: $action, childAdmin: $childAdmin);

        foreach ($this->getExtensions() as $extension) {
            $extension->configureTabMenu(admin: $this, menu: $menu, action: $action, childAdmin: $childAdmin);
        }

        $this->menu = $menu;

        return $this->menu;
    }
}
