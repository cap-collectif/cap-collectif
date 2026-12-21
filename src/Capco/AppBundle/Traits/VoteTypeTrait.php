<?php

namespace Capco\AppBundle\Traits;

use Capco\AppBundle\Enum\VoteType;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

trait VoteTypeTrait
{
    /**
     * @ORM\Column(name="votes_help_text", type="string", nullable=true)
     */
    private $votesHelpText;

    /**
     * @Assert\Choice(choices={0,1,2})
     *
     * @ORM\Column(name="vote_type", type="integer")
     */
    private $voteType = VoteType::DISABLED;

    /**
     * @ORM\Column(name="budget", type="float", nullable=true)
     */
    private $budget;

    /**
     * @ORM\Column(name="votes_limit", type="integer", nullable=true)
     *
     * @Assert\Length(min=1)
     */
    private $votesLimit;

    /**
     * @ORM\Column(name="votes_min", type="integer", nullable=true)
     *
     * @Assert\Length(min=1)
     */
    private $votesMin;

    /**
     * @ORM\Column(name="votes_ranking", type="boolean", nullable=false, options={"default": false})
     */
    private $votesRanking = false;

    /**
     * @ORM\Column(name="send_vote_confirmation_email", type="boolean", options={"default": false})
     */
    private bool $sendVoteConfirmationEmail = false;

    public function getSendVoteConfirmationEmail(): bool
    {
        return $this->sendVoteConfirmationEmail;
    }

    public function setSendVoteConfirmationEmail(bool $sendVoteConfirmationEmail): self
    {
        $this->sendVoteConfirmationEmail = $sendVoteConfirmationEmail;

        return $this;
    }

    /**
     * @return array<string, int>
     */
    public static function getVoteTypeLabels()
    {
        return [
            'global.disabled' => VoteType::DISABLED,
            'step.vote_type.simple' => VoteType::SIMPLE,
            'step.vote_type.budget' => VoteType::BUDGET,
        ];
    }

    public function isVotesRanking(): bool
    {
        return $this->votesRanking;
    }

    public function setVotesRanking(bool $value)
    {
        $this->votesRanking = $value;

        return $this;
    }

    public function getBudget()
    {
        return $this->budget;
    }

    public function setBudget(?float $budget = null): self
    {
        $this->budget = $budget;

        return $this;
    }

    public function isNumberOfVotesLimitted(): bool
    {
        return null !== $this->votesLimit;
    }

    public function getVotesLimit()
    {
        return $this->votesLimit;
    }

    public function setVotesLimit(?int $limit = null): self
    {
        $this->votesLimit = $limit;

        return $this;
    }

    public function getVoteType(): int
    {
        return $this->voteType;
    }

    public function setVoteType(int $voteType): self
    {
        $this->voteType = $voteType;

        return $this;
    }

    public function isVotable(): bool
    {
        return VoteType::DISABLED !== $this->voteType;
    }

    public function isBudgetVotable(): bool
    {
        return VoteType::BUDGET === $this->voteType;
    }

    public function getVotesHelpText()
    {
        return $this->votesHelpText;
    }

    public function setVotesHelpText(?string $votesHelpText = null): self
    {
        $this->votesHelpText = $votesHelpText;

        return $this;
    }

    public function getVotesMin(): ?int
    {
        return $this->votesMin;
    }

    public function setVotesMin(?int $votesMin): self
    {
        $this->votesMin = $votesMin;

        return $this;
    }
}
