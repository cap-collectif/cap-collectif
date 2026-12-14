<?php

namespace Capco\AppBundle\Entity\Organization;

use Capco\AppBundle\Entity\Interfaces\SluggableInterface;
use Capco\AppBundle\Model\TranslationInterface;
use Capco\AppBundle\Traits\SluggableTitleTrait;
use Capco\AppBundle\Traits\TranslationTrait;
use Capco\AppBundle\Traits\UuidTrait;
use Capco\AppBundle\Utils\Text;
use Capco\Capco\Facade\EntityInterface;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\Organization\OrganizationTranslationRepository")
 *
 * @ORM\Table(
 *  name="organization_translation",
 *  uniqueConstraints={
 *
 *    @ORM\UniqueConstraint(
 *      name="translation_unique",
 *      columns={"translatable_id", "locale"}
 *    )
 * })
 */
class OrganizationTranslation implements EntityInterface, SluggableInterface, TranslationInterface
{
    use SluggableTitleTrait;
    use TranslationTrait;
    use UuidTrait;

    /**
     * @ORM\Column(name="body", type="text", nullable=true)
     */
    private ?string $body = null;

    public static function getTranslatableEntityClass(): string
    {
        return Organization::class;
    }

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
        $excerpt = substr(string: (string) $this->body, offset: 0, length: $nb);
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
