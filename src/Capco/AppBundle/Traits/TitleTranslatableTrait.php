<?php

namespace Capco\AppBundle\Traits;

trait TitleTranslatableTrait
{
    public function getTitle(?string $locale = null, ?bool $fallbackToDefault = false): ?string
    {
        return $this->translate(locale: $locale, fallbackToDefault: $fallbackToDefault)->getTitle();
    }

    public function setTitle(string $title): self
    {
        $this->translate(locale: null, fallbackToDefault: false)->setTitle($title);

        return $this;
    }
}
