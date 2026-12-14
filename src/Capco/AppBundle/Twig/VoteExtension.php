<?php

namespace Capco\AppBundle\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class VoteExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction(name: 'capco_vote_object_url', callable: [VoteRuntime::class, 'getRelatedObjectUrl']),
            new TwigFunction(name: 'capco_vote_object', callable: [VoteRuntime::class, 'getRelatedObject']),
            new TwigFunction(name: 'capco_vote_object_admin_url', callable: [
                VoteRuntime::class,
                'getRelatedObjectAdminUrl',
            ]),
            new TwigFunction(name: 'capco_has_votable_step_not_future', callable: [
                VoteRuntime::class,
                'hasVotableStepNotFuture',
            ]),
        ];
    }
}
