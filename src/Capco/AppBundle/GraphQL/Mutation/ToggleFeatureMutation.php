<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\ApiToggleType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Toggle\Manager;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ToggleFeatureMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly Manager $toggleManager,
        private readonly FormFactoryInterface $formFactory
    ) {}

    public function __invoke(Argument $args)
    {
        $this->formatInput(input: $args);

        $feature = $args->offsetGet(offset: 'type');
        $enabled = $args->offsetGet(offset: 'enabled');
        unset($args['type']);
        $data = $args->getArrayCopy();

        // todo remove this check, it's useless https://github.com/cap-collectif/platform/issues/18474
        if (!$this->toggleManager->exists(name: $feature)) {
            throw new NotFoundHttpException(message: sprintf('The feature "%s" doesn\'t exists.', $feature));
        }

        $form = $this->formFactory->create(type: ApiToggleType::class);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            return $form;
        }

        if ($form->getData()['enabled']) {
            $this->toggleManager->activate(name: $feature);
        } else {
            $this->toggleManager->deactivate(name: $feature);
        }

        return [
            'featureFlag' => [
                'type' => $feature,
                'enabled' => $enabled,
            ],
        ];
    }
}
