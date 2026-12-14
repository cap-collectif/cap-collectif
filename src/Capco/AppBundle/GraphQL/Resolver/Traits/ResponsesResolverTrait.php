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
            = $context->offsetExists(key: 'disable_acl')
            && true === $context->offsetGet(key: 'disable_acl');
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
            elements: $this->abstractResponseRepository->getByProposal(proposal: $proposal, showPrivate: true) ?? []
        );
        $questions = $this->abstractQuestionRepository->findByProposalForm(form: $proposal->getForm());

        foreach ($questions as $question) {
            $this->handleQuestionResponses(question: $question, responses: $responses, parent: $proposal);
        }

        return $responses;
    }

    private function getResponsesForReply(Reply $reply): Collection
    {
        $responses = new ArrayCollection(
            elements: $this->abstractResponseRepository->getByReply(reply: $reply, showPrivate: true) ?? []
        );
        $questions = $reply->getQuestionnaire()
            ? $this->abstractQuestionRepository->findByQuestionnaire(questionnaire: $reply->getQuestionnaire())
            : new ArrayCollection();

        foreach ($questions as $question) {
            $this->handleQuestionResponses(question: $question, responses: $responses, parent: $reply);
        }

        return $responses;
    }

    private function getResponsesForEvaluation(ProposalEvaluation $evaluation): Collection
    {
        $responses = new ArrayCollection(
            elements: $this->abstractResponseRepository->getByEvaluation(evaluation: $evaluation, showPrivate: true) ?? []
        );
        $proposalForm = $evaluation->getProposal()->getProposalForm();
        $questions = $proposalForm->getEvaluationForm()
            ? $this->abstractQuestionRepository->findByQuestionnaire(
                questionnaire: $proposalForm->getEvaluationForm()
            )
            : new ArrayCollection();

        foreach ($questions as $question) {
            $this->handleQuestionResponses(question: $question, responses: $responses, parent: $evaluation);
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
                $response->setValue(value: $value);
            } else {
                $response = new ValueResponse();
            }
            // Transient responses are not persisted, so we assign a random token
            // to avoid Relay global ID collisions between multiple empty responses.
            $response->setId(id: $this->tokenGenerator->generateToken());
            $response->setQuestion(question: $question);
            $parent->setResponseOn(response: $response);
            $responses->add($response);
        }
    }
}
