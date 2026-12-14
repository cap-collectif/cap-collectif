<?php

namespace Capco\Tests\Helper;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Questions\QuestionnaireAbstractQuestion;
use Capco\AppBundle\Entity\Questions\SimpleQuestion;
use Capco\AppBundle\Helper\QuestionJumpsHandler;
use Capco\AppBundle\Repository\AbstractQuestionRepository;
use Capco\AppBundle\Repository\MultipleChoiceQuestionRepository;
use Capco\AppBundle\Repository\QuestionChoiceRepository;
use Capco\AppBundle\Repository\QuestionnaireAbstractQuestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Uses reflection to invoke a private method rather than exercising the public question-jump
 * behavior.
 */
class QuestionJumpsHandlerTest extends TestCase
{
    public function testEntityHasJumpsDetectsAlwaysJumpDestinationQuestion(): void
    {
        $handler = new QuestionJumpsHandler(
            questionChoiceRepository: $this->createMock(QuestionChoiceRepository::class),
            questionRepository: $this->createMock(AbstractQuestionRepository::class),
            formFactory: $this->createMock(FormFactoryInterface::class),
            em: $this->createMock(EntityManagerInterface::class),
            abstractQuestionRepo: $this->createMock(AbstractQuestionRepository::class),
            questionRepo: $this->createMock(QuestionnaireAbstractQuestionRepository::class),
            logger: $this->createMock(LoggerInterface::class),
            colorValidator: $this->createMock(ValidatorInterface::class),
            choiceQuestionRepository: $this->createMock(MultipleChoiceQuestionRepository::class),
            indexer: $this->createMock(Indexer::class)
        );

        $origin = new SimpleQuestion();
        $origin->setAlwaysJumpDestinationQuestion(alwaysJumpDestinationQuestion: new SimpleQuestion());

        $questionnaire = new Questionnaire();
        $questionnaire->addQuestion(question: (new QuestionnaireAbstractQuestion())->setQuestion(question: $origin));

        $method = new \ReflectionMethod(QuestionJumpsHandler::class, 'entityHasJumps');
        $method->setAccessible(accessible: true);

        self::assertTrue($method->invoke($handler, $questionnaire));
    }
}
