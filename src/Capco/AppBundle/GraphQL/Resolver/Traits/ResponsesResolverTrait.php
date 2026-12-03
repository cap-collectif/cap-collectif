<?php

namespace Capco\AppBundle\GraphQL\Resolver\Traits;

use Capco\AppBundle\Entity\Interfaces\Author;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalEvaluation;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Questions\MediaQuestion;
use Capco\AppBundle\Entity\Questions\MultipleChoiceQuestion;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Responses\MediaResponse;
use Capco\AppBundle\Entity\Responses\ValueResponse;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Util\TokenGenerator;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

trait ResponsesResolverTrait
{
    /**
     * @var AbstractQuestionRepository
     */
    private $abstractQuestionRepository;

    /**
     * @var AbstractResponseRepository
     */
    private $abstractResponseRepository;

    /**
     * @var TokenGenerator
     */
    private $tokenGenerator;

    public function filterVisibleResponses(
        iterable $responses,
        ?Author $author,
        $viewer,
        \ArrayObject $context,
        bool $isLegacyAnalyst = false,
        bool $isAnalyst = false,
        bool $canViewPrivateResponses = false
    ): iterable {
        $skipVerification
            = $context->offsetExists('disable_acl')
            && true === $context->offsetGet('disable_acl');
        $isAuthor = null !== $author && $author === $viewer;
        $isAnalystOrAdmin = $skipVerification;
        if (!$skipVerification) {
            $isAnalystOrAdmin
                = ($viewer instanceof User && $viewer->isAdmin()) || $isLegacyAnalyst || $isAnalyst;
        }
        $viewerCanSeePrivateResponses = $skipVerification || $isAuthor || $isAnalystOrAdmin || $canViewPrivateResponses;

        return $responses->filter(function ($response) use (
            $viewerCanSeePrivateResponses,
            $isAnalystOrAdmin
        ) {
            $privateFilter
                = !$response->getQuestion()->isPrivate() || $viewerCanSeePrivateResponses;
            $hiddenFilter = !$response->getQuestion()->getHidden() || $isAnalystOrAdmin;

            return $privateFilter && $hiddenFilter;
        });
    }

    private function getResponsesForProposal(Proposal $proposal): Collection
    {
        $responses = new ArrayCollection(
            $this->abstractResponseRepository->getByProposal($proposal, true) ?? []
        );
        $questions = $this->abstractQuestionRepository->findByProposalForm($proposal->getForm());

        foreach ($questions as $question) {
            $this->handleQuestionResponses($question, $responses, $proposal);
        }

        return $responses;
    }

    private function getResponsesForReply(Reply $reply): Collection
    {
        $responses = new ArrayCollection(
            $this->abstractResponseRepository->getByReply($reply, true) ?? []
        );
        $questions = $reply->getQuestionnaire()
            ? $this->abstractQuestionRepository->findByQuestionnaire($reply->getQuestionnaire())
            : new ArrayCollection();

        foreach ($questions as $question) {
            $this->handleQuestionResponses($question, $responses, $reply);
        }

        return $responses;
    }

    private function getResponsesForEvaluation(ProposalEvaluation $evaluation): Collection
    {
        $responses = new ArrayCollection(
            $this->abstractResponseRepository->getByEvaluation($evaluation, true) ?? []
        );
        $proposalForm = $evaluation->getProposal()->getProposalForm();
        $questions = $proposalForm->getEvaluationForm()
            ? $this->abstractQuestionRepository->findByQuestionnaire(
                $proposalForm->getEvaluationForm()
            )
            : new ArrayCollection();

        foreach ($questions as $question) {
            $this->handleQuestionResponses($question, $responses, $evaluation);
        }

        return $responses;
    }

    private function handleQuestionResponses(
        AbstractQuestion $question,
        Collection $responses,
        Proposal|ProposalEvaluation|Reply $parent
    ): void {
        $found = false;
        foreach ($responses as $response) {
            if ($response->getQuestion()->getId() === $question->getId()) {
                $found = true;
            }
        }
        if (!$found) {
            if ($question instanceof MediaQuestion) {
                $response = new MediaResponse();
            } elseif ($question instanceof MultipleChoiceQuestion) {
                $response = new ValueResponse();
                $value
                    = 'select' === $question->getInputType()
                        ? null
                        : ['labels' => [], 'other' => null];
                $response->setValue($value);
            } else {
                $response = new ValueResponse();
            }
            // Transient responses are not persisted, so we assign a random token
            // to avoid Relay global ID collisions between multiple empty responses.
            $response->setId($this->tokenGenerator->generateToken());
            $response->setQuestion($question);
            $parent->setResponseOn($response);
            $responses->add($response);
        }
    }
}
