<?php

namespace Capco\AppBundle\GraphQL\Mutation\CustomCode;

use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\CustomCodeVersioningService;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class RestoreCustomCodeVersionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(private readonly CustomCodeVersioningService $customCodeVersioning) {}

    /**
     * @return array{errorCode?: null|string, customCode?: null|array<string, mixed>, version?: null|array<string, mixed>}
     */
    public function __invoke(Argument $input, ?User $viewer = null): array
    {
        $this->formatInput(input: $input);

        try {
            $version = $this->customCodeVersioning->restore(
                versionId: GlobalIdResolver::getDecodedId(uuidOrGlobalId: $input->offsetGet(offset: 'versionId'), returnId: true),
                title: $input->offsetGet(offset: 'title'),
                authorName: $input->offsetGet(offset: 'authorName'),
                description: $input->offsetGet(offset: 'description'),
                referenceUrl: $input->offsetGet(offset: 'referenceUrl'),
                baseContentHash: $input->offsetGet(offset: 'baseContentHash'),
                createdByUser: $viewer
            );
        } catch (UserError $error) {
            return ['errorCode' => $error->getMessage()];
        }

        return [
            'customCode' => $this->findCustomCode(keyname: $version->getKeyname()),
            'version' => CustomCodeVersioningService::normalizeVersion(version: $version, includeContent: true),
        ];
    }

    /**
     * @return null|array<string, mixed>
     */
    private function findCustomCode(string $keyname): ?array
    {
        foreach ($this->customCodeVersioning->getConfiguration() as $customCode) {
            if ($customCode['keyname'] === $keyname) {
                return $customCode;
            }
        }

        return null;
    }
}
