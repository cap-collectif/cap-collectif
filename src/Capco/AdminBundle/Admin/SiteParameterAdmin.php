<?php

namespace Capco\AdminBundle\Admin;

use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\GraphQL\Mutation\UpdateSiteParameterMutation;
use Capco\AppBundle\SiteParameter\TimezoneChoices;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;

class SiteParameterAdmin extends AbstractAdmin
{
    protected ?string $classnameLabel = 'site_parameter';

    /** @var array<string, mixed> */
    protected array $datagridValues = ['_sort_order' => 'ASC', '_sort_by' => 'isEnabled'];

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        private readonly UpdateSiteParameterMutation $updateSiteParameterMutation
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

    public function postPersist($object): void
    {
        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $object);
    }

    public function postUpdate($object): void
    {
        $this->updateSiteParameterMutation->invalidateCache(siteParameter: $object);
    }

    protected function getHelpText(?string $text = null): ?string
    {
        $txt = '';
        $texts = explode(separator: ' ', string: (string) $text);
        if (\count(value: $texts) > 1) {
            foreach ($texts as $splittedText) {
                $txt .= ' ' . $this->getTranslator()->trans(id: $splittedText, parameters: [], domain: 'CapcoAppBundle');
            }

            return $txt;
        }

        return $this->getTranslator()->trans(id: $text, parameters: [], domain: 'CapcoAppBundle');
    }

    protected function configureFormFields(FormMapper $form): void
    {
        $form->add(name: 'isEnabled', type: null, options: [
            'label' => 'global.published',
            'required' => false,
        ]);

        /** @var SiteParameter $subject */
        $subject = $this->getSubject();

        // Some parameters are very specific
        switch ($subject->getKeyname()) {
            case 'homepage.jumbotron.margin':
                $form->add(name: 'value', type: ChoiceType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'choices' => [
                        'Pas de marge (0px)' => 0,
                        'Petites marges (50px)' => 50,
                        'Marges par défaut (100px)' => 100,
                        'Grandes marges (150px)' => 150,
                        'Marges importantes (200px)' => 200,
                    ],

                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                return;

            case 'global.timezone':
                $form->add(name: 'value', type: ChoiceType::class, options: [
                    'label' => 'global.timezone',
                    'required' => false,
                    'choices' => $this->getTimezonesList(),
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                return;

            default:
                break;
        }

        // Otherwise we render based on the type
        switch ($subject->getType()) {
            case SiteParameter::TYPE_SIMPLE_TEXT:
                $options = [
                    'label' => 'global.value',
                    'required' => false,
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ];
                if ($subject->isSocialNetworkDescription()) {
                    $options['help'] = 'admin.help.metadescription';
                    $options['attr']['max_length'] = 160;
                }
                $form->add(name: 'value', type: TextType::class, options: $options);

                break;

            case SiteParameter::TYPE_RICH_TEXT:
                // Decode the html to be display in BO
                // $subject->setValue(html_entity_decode($subject->getValue()));
                $form->add(name: 'value', type: CKEditorType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'config_name' => 'admin_editor',
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            case SiteParameter::TYPE_INTEGER:
                $form->add(name: 'value', type: IntegerType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            case SiteParameter::TYPE_JS:
                $form->add(name: 'value', type: TextareaType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                    'attr' => [
                        'rows' => 10,
                        'placeholder' => '<script type="text/javascript"> </script>',
                    ],
                ]);

                break;

            case SiteParameter::TYPE_EMAIL:
                $form->add(name: 'value', type: EmailType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'attr' => ['placeholder' => 'hello@exemple.com'],
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            case SiteParameter::TYPE_INTERN_URL:
            case SiteParameter::TYPE_URL:
                $form->add(name: 'value', type: UrlType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            case SiteParameter::TYPE_TEL_NB:
                $form->add(name: 'value', type: null, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            case SiteParameter::TYPE_BOOLEAN:
                $form->add(name: 'value', type: ChoiceType::class, options: [
                    'label' => 'global.value',
                    'required' => false,
                    'translation_domain' => 'CapcoAppBundle',
                    'choices' => ['global.enabled' => '1', 'global.disabled' => '0'],
                    'help' => $this->getHelpText(text: $subject->getHelpText()),
                ]);

                break;

            default:
                throw new \RuntimeException(message: 'Could not guess how to render your parameter.', code: 1);
        }
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->clearExcept(routeList: ['edit']);
    }

    protected function configure(): void
    {
        $this->setTemplate(name: 'edit', template: '@CapcoAdmin/CRUD/edit.html.twig');
    }

    /**
     * @return array<string, string>
     */
    private function getTimezonesList(): array
    {
        return TimezoneChoices::getChoices();
    }
}
