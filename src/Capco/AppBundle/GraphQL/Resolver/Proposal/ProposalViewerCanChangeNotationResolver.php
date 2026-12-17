<?php

declare(strict_types=1);

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Security\ProposalVoter;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class ProposalViewerCanChangeNotationResolver implements QueryInterface
{
    public function __construct(private readonly AuthorizationCheckerInterface $authorizationChecker) {}

    public function __invoke(Proposal $proposal): bool
    {
        return $this->authorizationChecker->isGranted(attribute: ProposalVoter::CHANGE_PROPOSAL_NOTATION, subject: $proposal);
    }
}
