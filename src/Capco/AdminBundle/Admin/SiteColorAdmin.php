<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Repository\SiteColorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class SiteColorAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'site_color';

    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'isEnabled',
    ];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly EntityManagerInterface $entityManager
    ) {
        parent::__construct(code: $code, class: $class, baseControllerName: $baseControllerName);
    }

    public function toString($object): string
    {
        if (!\is_object(value: $object)) {
            return '';
        }

        if (method_exists(object_or_class: $object, method: '__toString') && null !== $object->__toString()) {
            return $this->getTranslator()->trans(id: (string) $object, parameters: [], domain: 'CapcoAppBundle');
        }

        return parent::toString(object: $object);
    }

    public function postUpdate($object): void
    {
        $cacheDriver = $this->entityManager->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: SiteColorRepository::getValuesIfEnabledCacheKey());
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'isEnabled', type: null, options: [
                'label' => 'global.published',
                'required' => false,
            ])
            ->add(name: 'value', type: null, options: [
                'label' => 'global.value',
                'attr' => ['class' => 'minicolors-input'],
            ])
        ;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['edit']);
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/CRUD/edit.html.twig');
    }
}
