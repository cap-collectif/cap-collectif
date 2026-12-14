<?php

namespace Capco\AppBundle\Traits;

trait SluggableTranslatableTitleTrait
{
    use TitleTranslatableTrait;

    public function getSlug(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getSlug();
    }

    public function setSlug(string $slug): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setSlug($slug);

        return $this;
    }
}
