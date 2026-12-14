<?php

namespace Capco\AppBundle\Validator\Constraints;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

class AppendicesCorrespondToOpinionTypeValidator extends ConstraintValidator
{
    public function validate($opinion, Constraint $constraint)
    {
        $appendices = $opinion->getAppendices();
        if ($appendices->isEmpty()) {
            return;
        }

        $opinionType = $opinion->getOpinionType();
        $opinionTypeappendixTypes = $opinionType->getAppendixTypes();
        $opinionTypeappendixTypesIds = $opinionTypeappendixTypes->map(fn ($otat) => $otat->getAppendixType()->getId());

        if ($appendices->count() > 0) {
            foreach ($appendices as $appendix) {
                $at = $appendix->getAppendixType();
                if (!$at || !$opinionTypeappendixTypesIds->contains($at->getId())) {
                    $this->context
                        ->buildViolation(message: $constraint->message)
                        ->atPath(path: 'appendices')
                        ->addViolation()
                    ;

                    return;
                }
            }
        }
    }
}
