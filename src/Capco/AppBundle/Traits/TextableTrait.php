<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Utils\Text;
use Doctrine\ORM\Mapping as ORM;

trait TextableTrait
{
    /**
     * @ORM\Column(name="body", type="text")
     */
    private $body;

    public function getBody(): ?string
    {
        return $this->body;
    }

    public function getBodyText(): ?string
    {
        $result = Text::cleanNewline(value: $this->body);

        return Text::htmlToString(str: $result);
    }

    public function setBody(?string $body = null): self
    {
        $this->body = $body;

        return $this;
    }

    public function getBodyExcerpt(int $nb = 100): string
    {
        $excerpt = substr(string: $this->body, offset: 0, length: $nb);
        $excerpt .= '…';

        return $excerpt;
    }

    public function getBodyTextExcerpt(int $nb = 100): string
    {
        $text = Text::htmlToString(str: $this->getBody());

        if (\strlen(string: $text) > $nb) {
            $text = substr(string: $text, offset: 0, length: $nb);
            $text .= '[…]';
        }

        return Text::htmlToString(str: $text);
    }
}
