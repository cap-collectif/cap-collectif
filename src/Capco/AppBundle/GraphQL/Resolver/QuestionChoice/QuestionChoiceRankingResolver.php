<?php

namespace Capco\AppBundle\GraphQL\Resolver\QuestionChoice;

use Capco\AppBundle\Entity\QuestionChoice;
use Capco\AppBundle\Entity\Questions\AbstractQuestion;
use Capco\AppBundle\Entity\Responses\AbstractResponse;
use Capco\AppBundle\Enum\QuestionnaireType;
use Capco\AppBundle\GraphQL\Resolver\Questionnaire\QuestionnaireResultsAccessResolver;
use Capco\AppBundle\Repository\AbstractResponseRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;

class QuestionChoiceRankingResolver implements QueryInterface
{
    public function __construct(
        private readonly AbstractResponseRepository $responseRepository,
        private readonly QuestionnaireResultsAccessResolver $resultsAccess
    ) {}

    public function __invoke(QuestionChoice $questionChoice, ?User $viewer = null, ?\ArrayObject $context = null): ?array
    {
        $question = $questionChoice->getQuestion();
        if (!$this->resultsAccess->canViewQuestionResults(question: $question, context: $context)) {
            return [];
        }

        if ('ranking' !== $question->getInputType()) {
            return null;
        }

        $responses = $this->findRankingResponses(question: $question);
        $rankingArray = [];

        // Responses values are in an array so we can't directly request them. Maybe SQL request with JSON conditions ?
        foreach ($responses as $response) {
            $responseValue = $response ? $response->getValue() : null;
            if ($responseValue && isset($responseValue['labels'])) {
                $position = 0;
                foreach ($responseValue['labels'] as $label) {
                    ++$position;
                    if ($label === $questionChoice->getTitle()) {
                        $rankingArray[$position]['position'] = $position;
                        $rankingArray[$position]['responses'] ??= [];
                        $rankingArray[$position]['responses'][] = $response;
                    }
                }
            }
        }

        usort(array: $rankingArray, callback: fn ($a, $b) => $a['position'] <=> $b['position']);

        return $rankingArray;
    }

    /** @return AbstractResponse[] */
    private function findRankingResponses(AbstractQuestion $question): array
    {
        $questionnaire = $question->getQuestionnaire();
        $canHaveResponsesWithoutReply = null === $questionnaire || QuestionnaireType::QUESTIONNAIRE_ANALYSIS === $questionnaire->getType();
        if ($canHaveResponsesWithoutReply) {
            return $this->responseRepository->findBy(criteria: ['question' => $question]);
        }

        return $this->responseRepository->findReplyResponsesByQuestion(
            question: $question,
            questionnaire: $questionnaire
        );
    }
}
