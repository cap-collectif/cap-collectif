<?php

namespace Capco\AppBundle\GraphQL\Mutation\District;

use Capco\AppBundle\Entity\District\GlobalDistrict;
use Capco\AppBundle\Form\GlobalDistrictType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateGlobalDistrictMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        protected EntityManagerInterface $em,
        protected FormFactoryInterface $formFactory,
        protected LoggerInterface $logger,
        protected GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(Argument $input, $viewer): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();

        $globalDistrict = $this->globalIdResolver->resolve(uuidOrGlobalId: $input->offsetGet(offset: 'id'), userOrAnon: $viewer);

        if (!$globalDistrict instanceof GlobalDistrict) {
            $error = [
                'message' => sprintf('Unknown project district with id: %s', $input->offsetGet(offset: 'id')),
            ];
            $this->logger->error(
                message: sprintf('Unknown project district with id: %s', $input->offsetGet(offset: 'id'))
            );

            return ['district' => null, 'userErrors' => [$error]];
        }

        unset($values['id']);
        LocaleUtils::indexTranslations(values: $values);

        $form = $this->formFactory->create(type: GlobalDistrictType::class, data: $globalDistrict);
        $form->submit(submittedData: $values, clearMissing: false);

        if (!$form->isValid()) {
            $error = ['message' => 'Error during form validation.'];
            $this->logger->error(message: 'Error during form validation.');

            return ['district' => null, 'userErrors' => [$error]];
        }

        $this->em->flush();

        return ['district' => $globalDistrict, 'userErrors' => []];
    }
}
