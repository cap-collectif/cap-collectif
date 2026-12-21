<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;

/**
 * @Annotation
 */
class DidNotAlreadyVote extends Constraint
{
    /** @var string */
    public $message = 'global.already_voted';

    /** @var string */
    public $repositoryPath = '';

    /** @var string */
    public $objectPath = '';

    public function validatedBy()
    {
        return DidNotAlreadyVoteValidator::class;
    }

    public function getTargets()
    {
        return self::CLASS_CONSTRAINT;
    }
}
