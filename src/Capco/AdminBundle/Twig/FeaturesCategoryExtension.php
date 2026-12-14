<?php

namespace Capco\AdminBundle\Twig;

use Capco\AdminBundle\Resolver\FeaturesCategoryResolver;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class FeaturesCategoryExtension extends AbstractExtension
{
    protected $resolver;

    public function __construct(FeaturesCategoryResolver $resolver)
    {
        $this->resolver = $resolver;
    }

    public function getFunctions()
    {
        return [
            new TwigFunction(name: 'is_category_enabled', callable: $this->isCategoryEnabled(...)),
            new TwigFunction(name: 'is_admin_enabled', callable: $this->isAdminEnabled(...)),
            new TwigFunction(name: 'get_enabled_pages_categories', callable: $this->getEnabledPagesCategories(...)),
            new TwigFunction(name: 'get_enabled_settings_categories', callable: $this->getEnabledSettingsCategories(...)),
        ];
    }

    public function isCategoryEnabled(string $category): bool
    {
        return $this->resolver->isCategoryEnabled($category);
    }

    public function isAdminEnabled($admin): bool
    {
        return $this->resolver->isAdminEnabled($admin);
    }

    public function getEnabledPagesCategories(): array
    {
        return $this->resolver->getEnabledPagesCategories();
    }

    public function getEnabledSettingsCategories(): array
    {
        return $this->resolver->getEnabledSettingsCategories();
    }
}
