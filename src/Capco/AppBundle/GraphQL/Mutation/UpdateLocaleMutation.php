<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class UpdateLocaleMutation implements MutationInterface
{
    use MutationTrait;

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, RequestStack $requestStack): array
    {
        $this->formatInput(input: $input);
        $locale = $input->offsetGet(offset: 'locale');

        $request = $requestStack->getCurrentRequest();
        if (null !== $request) {
            $request->setLocale(locale: $locale);

            if ($request->hasSession()) {
                $request->getSession()->set(name: '_locale', value: $locale);
            }
        }

        return ['locale' => $locale];
    }
}
