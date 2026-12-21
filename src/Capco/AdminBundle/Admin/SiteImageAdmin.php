<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\Repository\SiteImageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Sonata\AdminBundle\Object\Metadata;
use Sonata\AdminBundle\Object\MetadataInterface;
use Sonata\AdminBundle\Route\RouteCollectionInterface;

class SiteImageAdmin extends AbstractAdmin
{
    /** @var array<string, mixed> */
    protected array $datagridValues = [
        '_sort_order' => 'ASC',
        '_sort_by' => 'isEnabled',
    ];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly MediaProvider $mediaProvider,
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
            return $this->getTranslator()
                ->trans(id: (string) $object, parameters: [], domain: 'CapcoAppBundle')
            ;
        }

        return parent::toString(object: $object);
    }

    public function postUpdate($object): void
    {
        $cacheDriver = $this->entityManager->getConfiguration()->getResultCacheImpl();
        $cacheDriver->delete(id: SiteImageRepository::getValuesIfEnabledCacheKey());
    }

    // For mosaic view
    public function getObjectMetadata($object): MetadataInterface
    {
        $media = $object->getMedia();
        if ($media) {
            return new Metadata(
                title: $object->getTitle(),
                description: null,
                image: $this->mediaProvider->generatePublicUrl(
                    media: $media,
                    format: $this->mediaProvider->getFormatName(media: $media, format: 'form')
                )
            );
        }

        return parent::getObjectMetadata(object: $object);
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form
            ->add(name: 'isEnabled', type: null, options: [
                'label' => 'global.published',
                'required' => false,
            ])
            ->add(name: 'media', type: ModelListType::class, options: [
                'required' => false,
                'label' => 'global.image',
                'help' => 'admin.help.social_network_thumbnail',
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
