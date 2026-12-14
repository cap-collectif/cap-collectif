<?php

namespace Capco\AppBundle\Traits;

use Doctrine\ORM\Mapping as ORM;

trait PublishableTrait
{
    /**
     * @ORM\Column(name="published", type="boolean", nullable=false)
     */
    private bool $published = false;

    /**
     * @ORM\Column(name="publishedAt", type="datetime", nullable=true)
     */
    private ?\DateTime $publishedAt = null;

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setPublishedAt(\DateTime $publishedAt): self
    {
        $this->published = true;
        $this->publishedAt = $publishedAt;

        return $this;
    }

    public function unpublish(): self
    {
        $this->published = false;

        return $this;
    }

    public function getPublishedAt(): ?\DateTime
    {
        return $this->publishedAt;
    }

    public function getPublishableUntil(): ?\DateTime
    {
        return $this->getStep() ? $this->getStep()->getEndAt() : null;
    }
}
