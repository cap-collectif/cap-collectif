<?php

namespace Capco\AppBundle\GraphQL\Resolver\Project;

use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\DataLoader\Project\ProjectProposalsDataLoader;
use GraphQL\Executor\Promise\Promise;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\QueryInterface;
use Overblog\GraphQLBundle\Relay\Connection\Output\Connection;
use Overblog\PromiseAdapter\PromiseAdapterInterface;

class ProjectProposalsResolver implements QueryInterface
{
    public function __construct(
        protected ProjectProposalsDataLoader $dataLoader,
        protected PromiseAdapterInterface $promiseAdapter
    ) {}

    public function __invoke(Project $project, ?Arg $args = null, $viewer = null): Promise
    {
        if (!$args) {
            $args = new Arg(rawArguments: [
                'first' => 0,
                'orderBy' => ['field' => 'PUBLISHED_AT', 'direction' => 'ASC'],
            ]);
        }

        // The visibility of proposals awaiting moderation depends on the viewer.
        return $this->dataLoader->load(key: compact('args', 'project', 'viewer'));
    }

    public function resolveSync(Project $project, ?Arg $args = null): Connection
    {
        $conn = null;

        $this->promiseAdapter->await(
            promise: $this->__invoke(project: $project, args: $args)->then(onFulfilled: function (Connection $value) use (&$conn) {
                $conn = $value;
            })
        );

        return $conn;
    }
}
