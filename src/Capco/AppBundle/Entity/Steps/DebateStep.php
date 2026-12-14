<?php

namespace Capco\AppBundle\Entity\Steps;

use Capco\AppBundle\Entity\Debate\Debate;
use Capco\AppBundle\Entity\Debate\DebateArticle;
use Capco\AppBundle\Entity\Interfaces\ParticipativeStepInterface;
use Capco\AppBundle\Enum\DebateType;
use Capco\AppBundle\Traits\TimelessStepTrait;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\DebateStepRepository")
 */
class DebateStep extends AbstractStep implements ParticipativeStepInterface
{
    use TimelessStepTrait;

    final public const TYPE = 'debate';

    /**
     * @ORM\OneToOne(targetEntity="Capco\AppBundle\Entity\Debate\Debate", mappedBy="step", cascade={"persist"})
     */
    private Debate $debate;

    /**
     * @ORM\Column(name="is_anonymous_participation_allowed", type="boolean", nullable=false, options={"default" = false})
     */
    private bool $isAnonymousParticipationAllowed = false;

    /**
     * @ORM\Column(name="debate_type", type="string", options={"default":"FACE_TO_FACE"})
     *
     * @Assert\Choice(choices = {"WYSIWYG", "FACE_TO_FACE"})
     */
    private string $debateType = DebateType::FACE_TO_FACE;

    /**
     * @ORM\Column(name="debate_content", type="text", nullable=true)
     */
    private ?string $debateContent = null;

    /**
     * @ORM\Column(name="debate_content_using_jodit_wysiwyg", type="boolean", nullable=false, options={"default": false})
     */
    private bool $debateContentUsingJoditWysiwyg = false;

    /**
     * When we create a debate step, we also create a debate.
     */
    public function __construct(Debate $debate)
    {
        parent::__construct();
        $this->debate = $debate;
        $debate->setStep(step: $this);
    }

    public function __clone()
    {
        if ($this->id) {
            parent::__clone();
            $clonedDebate = clone $this->debate;
            $clonedDebate->setStep(step: $this);
            $this->debate = $clonedDebate;
        }
    }

    public function isDebateContentUsingJoditWysiwyg(): bool
    {
        return $this->debateContentUsingJoditWysiwyg;
    }

    public function setDebateContentUsingJoditWysiwyg(bool $debateContentUsingJoditWysiwyg): self
    {
        $this->debateContentUsingJoditWysiwyg = $debateContentUsingJoditWysiwyg;

        return $this;
    }

    public function getDebate(): ?Debate
    {
        return $this->debate ?? null;
    }

    public function getType(): string
    {
        return self::TYPE;
    }

    /**
     * @return Collection|DebateArticle[]
     */
    public function getArticles(): Collection
    {
        return $this->getDebate()->getArticles();
    }

    public function addArticle(DebateArticle $article): self
    {
        $this->getDebate()->addArticle(article: $article);

        return $this;
    }

    public function removeArticle(DebateArticle $article): self
    {
        $this->getDebate()->removeArticle(article: $article);

        return $this;
    }

    public function isDebateStep(): bool
    {
        return true;
    }

    public function isParticipative(): bool
    {
        return true;
    }

    public function isVotable(): bool
    {
        return true;
    }

    public function isAnonymousParticipationAllowed(): bool
    {
        return $this->isAnonymousParticipationAllowed;
    }

    public function setIsAnonymousParticipationAllowed(bool $isAnonymousParticipationAllowed): self
    {
        $this->isAnonymousParticipationAllowed = $isAnonymousParticipationAllowed;

        return $this;
    }

    public function getDebateType(): string
    {
        return $this->debateType;
    }

    public function setDebateType(string $debateType): self
    {
        $this->debateType = $debateType;

        return $this;
    }

    public function getDebateContent(): ?string
    {
        return $this->debateContent;
    }

    public function setDebateContent(?string $debateContent): self
    {
        $this->debateContent = $debateContent;

        return $this;
    }

    public function setDebate(Debate $debate): self
    {
        $this->debate = $debate;

        return $this;
    }
}
