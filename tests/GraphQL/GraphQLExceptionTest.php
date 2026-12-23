<?php

namespace Capco\Tests\GraphQL;

use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\Forms;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Checks public validation factories with real submitted forms and client-visible errors.
 */
class GraphQLExceptionTest extends TestCase
{
    public function testNestedFormErrorsRemainSeparateClientVisibleErrors(): void
    {
        $form = Forms::createFormFactory()->createBuilder()
            ->add(child: 'title', type: TextType::class)
            ->getForm()
        ;
        $form->submit(submittedData: ['title' => '']);
        $form->addError(error: new FormError(message: 'Invalid contribution.'));
        $form->get(name: 'title')->addError(error: new FormError(message: 'A title is required.'));

        $errors = GraphQLException::fromFormErrors(form: $form)->getErrors();

        $messages = [];
        foreach ($errors as $key => $error) {
            $messages[$key] = $error->getMessage();
            self::assertTrue($error->isClientSafe());
        }

        self::assertSame([
            'Invalid contribution.',
            'A title is required.',
        ], $messages);
    }

    public function testStringErrorRemainsClientVisible(): void
    {
        $errors = GraphQLException::fromString(message: 'Invalid data.')->getErrors();

        self::assertCount(1, $errors);
        self::assertSame('Invalid data.', $errors[0]->getMessage());
        self::assertTrue($errors[0]->isClientSafe());
    }
}
