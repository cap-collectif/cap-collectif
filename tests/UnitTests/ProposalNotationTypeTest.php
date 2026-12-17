<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Form\ProposalNotationType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\FormTypeGuesserInterface;
use Symfony\Component\Form\Guess\Guess;
use Symfony\Component\Form\Guess\TypeGuess;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;

/**
 * @internal
 *
 * @coversNothing
 */
final class ProposalNotationTypeTest extends TestCase
{
    public function testRejectsNegativeEstimation(): void
    {
        $form = $this->createForm(proposal: new Proposal());
        $form->submit(submittedData: ['estimation' => -1], clearMissing: false);

        self::assertFalse($form->isValid());
        $violation = $form->get(name: 'estimation')->getErrors()->current()->getCause();
        self::assertInstanceOf(ConstraintViolationInterface::class, $violation);
        self::assertSame(PositiveOrZero::TOO_LOW_ERROR, $violation->getCode());
    }

    /** @dataProvider validEstimations */
    public function testAcceptsNonNegativeOrClearedEstimation(?float $estimation): void
    {
        $proposal = (new Proposal())->setEstimation(estimation: 100.0);
        $form = $this->createForm(proposal: $proposal);
        $form->submit(submittedData: ['estimation' => $estimation], clearMissing: false);

        self::assertTrue($form->isValid());
        self::assertSame($estimation, $proposal->getEstimation());
    }

    /** @return iterable<string, array{?float}> */
    public static function validEstimations(): iterable
    {
        yield 'zero' => [0.0];

        yield 'positive amount' => [12.5];

        yield 'cleared amount' => [null];
    }

    private function createForm(Proposal $proposal): FormInterface
    {
        $typeGuesser = $this->createStub(FormTypeGuesserInterface::class);
        $typeGuesser->method('guessType')->willReturnMap([
            [Proposal::class, 'likers', new TypeGuess(type: CollectionType::class, options: [], confidence: Guess::HIGH_CONFIDENCE)],
        ]);

        return Forms::createFormFactoryBuilder()
            ->addTypeGuesser(typeGuesser: $typeGuesser)
            ->addExtension(extension: new ValidatorExtension(validator: Validation::createValidator()))
            ->getFormFactory()
            ->create(type: ProposalNotationType::class, data: $proposal)
        ;
    }
}
