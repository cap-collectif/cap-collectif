<?php

namespace Capco\Tests\UnitTests;

use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Form\Step\ConsultationStepFormType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

/**
 * @internal
 */
final class ConsultationRequirementsTest extends TestCase
{
    public function testOptionalInformationIsRejectedOnlyForConsultations(): void
    {
        foreach ([new ConsultationStep(), new CollectStep()] as $step) {
            $constraints = [];
            $builder = $this->createMock(FormBuilderInterface::class);
            $builder->method('getData')->willReturn($step);
            $builder->method('add')->willReturnCallback(static function ($name, $type = null, $options = []) use ($builder, &$constraints) {
                if ('requirements' === $name) {
                    $constraints = array_filter($options['constraints'], static fn ($constraint) => $constraint instanceof Callback);
                }

                return $builder;
            });
            (new ConsultationStepFormType())->buildForm($builder, []);
            $validator = Validation::createValidator();
            foreach ([Requirement::FIRSTNAME, Requirement::CHECKBOX, Requirement::USAGE_FIRSTNAME] as $type) {
                $requirements = [(new Requirement())->setType($type)->setOptional(true)];
                if (Requirement::USAGE_FIRSTNAME === $type) {
                    $requirements[] = (new Requirement())->setType(Requirement::FIRSTNAME);
                }
                self::assertCount($step instanceof ConsultationStep ? 1 : 0, $validator->validate($requirements, $constraints));
            }
            self::assertCount(0, $validator->validate([(new Requirement())->setType(Requirement::FIRSTNAME)], $constraints));
        }
    }
}
