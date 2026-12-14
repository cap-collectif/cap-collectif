<?php

namespace Capco\AppBundle\GraphQL\Resolver\Proposal;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Resolver\Traits\ResolverTrait;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Error\UserWarning;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class ProposalAdminUrlResolver implements QueryInterface
{
    use ResolverTrait;

    protected $router;

    public function __construct(RouterInterface $router)
    {
        $this->router = $router;
    }

    public function __invoke(
        Proposal $proposal,
        ?User $viewer = null,
        ?\ArrayObject $context = null
    ): ?string {
        $isAuthorized = $this->isAdminOrAuthorized(context: $context, viewer: $viewer);

        if (!$isAuthorized) {
            $project = $proposal->getProject();
            $owner = $project->getOwner();
            if ($owner instanceof Organization) {
                $isAuthorized = $viewer->isMemberOfOrganization(organization: $owner);
            } elseif ($owner instanceof User) {
                $isAuthorized = $owner === $viewer;
            }
        }

        if (!$isAuthorized) {
            throw new UserWarning(message: 'Access denied to this field.');
        }

        return $this->getEditUrl(proposal: $proposal);
    }

    public function getEditUrl(Proposal $proposal): string
    {
        return $this->router->generate(
            'admin_capco_app_proposal_edit',
            ['id' => $proposal->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL
        );
    }
}
