<?php

namespace Capco\AppBundle\GraphQL\Exceptions;

use Overblog\GraphQLBundle\Error\UserErrors;
use Symfony\Component\Form\FormInterface;

final class GraphQLException
{
    public static function fromString($message): UserErrors
    {
        return new UserErrors(errors: [$message]);
    }

    public static function fromFormErrors(FormInterface $form): UserErrors
    {
        return new UserErrors(errors: self::getPlainErrors(form: $form));
    }

    public static function getPlainErrors($form)
    {
        $errors = [];

        foreach ($form->getErrors() as $error) {
            $errors[] = $error->getMessage();
        }

        foreach ($form->all() as $child) {
            if ($child->isSubmitted() && !$child->isValid()) {
                $errors = array_merge($errors, self::getPlainErrors(form: $child));
            }
        }

        return $errors;
    }
}
