<?php

namespace Capco\AdminBundle\Controller;

use Capco\AdminBundle\Admin\SiteParameterAdmin;
use Capco\AdminBundle\Resolver\FeaturesCategoryResolver;
use Capco\AppBundle\Entity\MenuItem;
use Capco\AppBundle\Entity\SiteParameter;
use Capco\AppBundle\Repository\AbstractSSOConfigurationRepository;
use Capco\AppBundle\Repository\MenuItemRepository;
use Capco\AppBundle\Repository\SiteColorRepository;
use Capco\AppBundle\Repository\SiteImageRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\AppBundle\Security\SettingsVoter;
use Capco\AppBundle\Toggle\Manager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Sonata\AdminBundle\Admin\BreadcrumbsBuilderInterface;
use Sonata\AdminBundle\Admin\Pool;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class SettingsController extends Controller
{
    protected const EXCLUDED_SETTINGS_KEYNAME = ['events.map.country'];

    public function __construct(
        private readonly AbstractSSOConfigurationRepository $SSOConfigurationRepository,
        private readonly MenuItemRepository $menuItemRepository,
        private readonly FeaturesCategoryResolver $featuresCategoryResolver,
        private readonly BreadcrumbsBuilderInterface $breadcrumbsBuilder,
        private readonly Pool $pool,
        private readonly SiteParameterRepository $siteParameterRepository,
        private readonly SiteParameterAdmin $siteParameterAdmin,
        private readonly SiteImageRepository $siteImageRepository,
        private readonly SiteColorRepository $siteColorRepository,
        private readonly Manager $manager,
        private readonly TranslatorInterface $translator
    ) {}

    /**
     * @Route("/admin/settings/pages.registration/list", name="capco_admin_settings_registration")
     *
     * @Template("@CapcoAdmin/Settings/registration.html.twig")
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    public function registrationAction(Request $request): array
    {
        return [
            'breadcrumbs_builder' => $this->breadcrumbsBuilder,
            'action' => 'list',
            'admin' => $this->siteParameterAdmin,
            'admin_pool' => $this->pool,
        ];
    }

    /**
     * @Route("/admin/settings/{category}/list", name="capco_admin_settings")
     *
     * @Template("@CapcoAdmin/Settings/list.html.twig")
     *
     * @return array<string, mixed>
     */
    public function listAction(Request $request, mixed $category)
    {
        if (!$this->isGranted(attribute: SettingsVoter::VIEW, subject: $category)) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->featuresCategoryResolver->isCategoryEnabled(category: $category)) {
            throw $this->createNotFoundException();
        }
        $parameters = $this->getFeaturedParameters(category: $category);
        $images = $this->siteImageRepository->findBy(
            criteria: [
                'category' => $category,
            ],
            orderBy: ['position' => 'ASC']
        );
        $colors = $this->siteColorRepository->findBy(
            criteria: [
                'category' => $category,
            ],
            orderBy: ['position' => 'ASC']
        );
        $toggles = $this->featuresCategoryResolver->getTogglesByCategory(category: $category);
        $group = $this->featuresCategoryResolver->getGroupNameForCategory(category: $category);

        return [
            'breadcrumbs_builder' => $this->breadcrumbsBuilder,
            'admin_pool' => $this->pool,
            'action' => 'list',
            'admin' => $this->siteParameterAdmin,
            'category' => $category,
            'parameters' => $parameters,
            'colors' => $colors,
            'images' => $images,
            'toggles' => $toggles,
            'current_group_label' => $group,
        ];
    }

    /**
     * @Route("/admin/features/{toggle}/switch", name="capco_admin_feature_switch")
     *
     * @Template()
     *
     * TODO this is a security breach (GET request), delete me when we rebuild features page.
     */
    public function switchToggleAction(string $toggle): RedirectResponse
    {
        if (!$this->get(id: 'security.authorization_checker')->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        $adminAllowedFeatures = array_merge(Manager::ADMIN_ALLOWED_FEATURES, [
            Manager::allow_users_to_propose_events,
        ]);
        if (
            !\in_array(needle: $toggle, haystack: $adminAllowedFeatures)
            && !$this->get(id: 'security.authorization_checker')->isGranted('ROLE_SUPER_ADMIN')
        ) {
            throw $this->createAccessDeniedException();
        }

        $value = $this->manager->switchValue(name: $toggle);
        if ('developer_documentation' === $toggle) {
            /** Create a service that handle the `isEnabled` value of
             * the associated entities which is trigger when value is switched.
             */
            /** @var MenuItem $developerDocumentation */
            $developerDocumentation = $this->menuItemRepository->findOneByLink(link: 'developer');
            $developerDocumentation->setIsEnabled(isEnabled: $value);
            $this->getDoctrine()
                ->getManager()
                ->flush()
            ;
        }
        /*  We set the `enabled` value of the SSOConfiguration as the same value as the feature toggle
         *  This can be moved to a listener or a service that handle all the actions that must be trigger
         *  by the feature toggle but it's not disturbing for now.
         */
        if (
            false === $value
            && 'login_franceconnect' === $toggle
            && ($franceConnectConfiguration = $this->SSOConfigurationRepository->find(id: 'franceConnect'))
        ) {
            // @var $franceConnectConfiguration FranceConnectSSOConfiguration
            $franceConnectConfiguration->setEnabled(enabled: $value);
            $this->getDoctrine()
                ->getManager()
                ->flush()
            ;
        }
        if ($value) {
            $message = $this->translator->trans(id: 'features.switch.enabled', parameters: [], domain: 'CapcoAppBundle');
        } else {
            $message = $this->translator->trans(id: 'features.switch.disabled', parameters: [], domain: 'CapcoAppBundle');
        }
        $this->get(id: 'session')
            ->getFlashBag()
            ->add('success', $message)
        ;
        $category = $this->featuresCategoryResolver->findCategoryForToggle(toggle: $toggle);

        return $this->redirect(
            url: $this->generateUrl(route: 'capco_admin_settings', parameters: [
                'category' => $category ?? 'settings.modules',
            ])
        );
    }

    /**
     * @return array<SiteParameter>
     */
    private function getFeaturedParameters(string $category): array
    {
        $parameters = $this->siteParameterRepository->findBy(
            criteria: [
                'category' => $category,
            ],
            orderBy: ['position' => 'ASC']
        );

        $parameters = array_filter(
            array: $parameters,
            callback: static fn (SiteParameter $parameter) => !\in_array(needle: $parameter->getKeyname(), haystack: self::EXCLUDED_SETTINGS_KEYNAME, strict: true)
        );

        return $parameters;
    }
}
