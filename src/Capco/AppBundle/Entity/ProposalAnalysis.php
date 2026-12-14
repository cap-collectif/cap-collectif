<?php

namespace Capco\AppBundle\Entity;

use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\Traits\HasResponsesTrait;
use Capco\AppBundle\Traits\TimestampableTrait;
use Capco\AppBundle\Traits\UuidTrait;
use Capco\AppBundle\Validator\Constraints as CapcoAssert;
use Capco\Capco\Facade\EntityInterface;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\Timestampable\Timestampable;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass="Capco\AppBundle\Repository\ProposalAnalysisRepository")
 *
 * @ORM\Table(name="proposal_analysis")
 *
 * @CapcoAssert\HasResponsesToRequiredQuestions(message="reply.missing_required_responses", formField="evaluationForm")
 */
class ProposalAnalysis implements EntityInterface, Timestampable, \Stringable
{
    use HasResponsesTrait;
    use TimestampableTrait;
    use UuidTrait;

    /**
     * @ORM\ManyToOne(targetEntity="Capco\AppBundle\Entity\Proposal", inversedBy="analyses")
     *
     * @ORM\JoinColumn(nullable=false, referencedColumnName="id", onDelete="CASCADE")
     */
    private Proposal $proposal;

    /**
     * @ORM\Column(type="string", nullable=false)
     *
     * @Assert\Choice(choices = {"IN_PROGRESS", "TOO_LATE", "FAVOURABLE", "UNFAVOURABLE", "NONE"})
     */
    private string $state = ProposalStatementState::IN_PROGRESS;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\Responses\AbstractResponse", mappedBy="analysis", cascade={"persist"})
     */
    private Collection $responses;

    // TODO: Rename to analyst.

    /**
     * @ORM\ManyToOne(targetEntity="Capco\UserBundle\Entity\User")
     *
     * @ORM\JoinColumn(name="updated_by", nullable=true, referencedColumnName="id")
     */
    private ?User $updatedBy = null;

    /**
     * @Gedmo\Timestampable(on="update")
     *
     * @ORM\Column(type="datetime", name="updated_at")
     */
    private $updatedAt;

    /**
     * @ORM\OneToMany(targetEntity="Capco\AppBundle\Entity\ProposalAnalysisComment", mappedBy="proposalAnalysis",  cascade={"persist", "remove"})
     */
    private Collection $comments;

    public function __construct()
    {
        $this->responses = new ArrayCollection();
        $this->comments = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->getId() ? $this->getProposal()->getTitle() : '';
    }

    public function getResponsesQuestions(): Collection
    {
        return $this->getEvaluationForm()
            ? $this->getEvaluationForm()->getRealQuestions()
            : new ArrayCollection();
    }

    public function setResponseOn(AbstractResponse $response): void
    {
        $response->setAnalysis(analysis: $this);
    }

    public function getProposal(): Proposal
    {
        return $this->proposal;
    }

    public function setProposal(Proposal $proposal): self
    {
        $this->proposal = $proposal;

        return $this;
    }

    public function getState(): string
    {
        return $this->state;
    }

    public function setState(string $state): self
    {
        $this->state = $state;

        return $this;
    }

    public function getUpdatedBy(): ?User
    {
        return $this->updatedBy;
    }

    public function setUpdatedBy(?User $updatedBy): self
    {
        $this->updatedBy = $updatedBy;

        return $this;
    }

    public function getEvaluationForm(): ?Questionnaire
    {
        $proposalForm = $this->getProposal()->getProposalForm();

        if (!$proposalForm) {
            return null;
        }

        $analysisConfiguration = $proposalForm->getAnalysisConfiguration();

        if (!$analysisConfiguration) {
            return null;
        }

        return $analysisConfiguration->getEvaluationForm();
    }

    public function canDisplay(): bool
    {
        return true;
    }

    public function getConcernedUsers(): ArrayCollection
    {
        $proposal = $this->getProposal();
        $supervisor = $proposal->getSupervisor();
        $decisionMaker = $proposal->getDecisionMaker();

        $users = new ArrayCollection(elements: [$supervisor, $decisionMaker, $this->updatedBy]);

        return $users->filter(p: fn ($user) => null !== $user);
    }

    public function addComment(Comment $comment): self
    {
        if (!$this->comments->contains(element: $comment)) {
            $this->comments->add($comment);
        }

        return $this;
    }

    public function removeComment(Comment $comment): self
    {
        $this->comments->removeElement(element: $comment);

        return $this;
    }
}
