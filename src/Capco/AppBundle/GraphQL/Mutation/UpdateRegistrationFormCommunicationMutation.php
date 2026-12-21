<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\RegistrationForm;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\RegistrationFormRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

class UpdateRegistrationFormCommunicationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RegistrationFormRepository $registrationFormRepository
    ) {}

    /**
     * @return array<string, RegistrationForm>
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);
        $arguments = $input->getArrayCopy();

        $registrationForm = $this->registrationFormRepository->findCurrent();
        if (!$registrationForm) {
            throw new UserError(message: 'No registration form');
        }

        if (isset($arguments['topTextDisplayed'])) {
            $registrationForm->setTopTextDisplayed(topTextDisplayed: $arguments['topTextDisplayed']);
        }
        if (isset($arguments['bottomTextDisplayed'])) {
            $registrationForm->setBottomTextDisplayed(bottomTextDisplayed: $arguments['bottomTextDisplayed']);
        }

        $registrationForm->setTopTextUsingJoditWysiwyg(topTextUsingJoditWysiwyg: $arguments['topTextUsingJoditWysiwyg'] ?? false);
        $registrationForm->setBottomTextUsingJoditWysiwyg(bottomTextUsingJoditWysiwyg: $arguments['bottomTextUsingJoditWysiwyg'] ?? false);

        if (isset($arguments['translations'])) {
            foreach ($arguments['translations'] as $translation) {
                $registrationForm
                    ->translate(locale: $translation['locale'], fallbackToDefault: false)
                    ->setTopText($translation['topText'] ?? '')
                    ->setBottomText($translation['bottomText'] ?? '')
                ;
            }
            $registrationForm->mergeNewTranslations();
        }

        $this->em->flush();

        return compact(var_name: 'registrationForm');
    }
}
