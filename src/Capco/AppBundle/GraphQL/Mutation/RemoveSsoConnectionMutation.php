<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Enum\AvailableSso;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\User\AccountConfirmationSender;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Form\Type\CreatePasswordFormType;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class RemoveSsoConnectionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordEncoderInterface $passwordEncoder,
        private readonly Publisher $publisher,
        private readonly LoggerInterface $logger,
        private readonly FormFactoryInterface $formFactory,
        private readonly FranceConnectLogoutHandler $franceConnectLogoutHandler,
        private readonly RouterInterface $router,
        private readonly AccountConfirmationSender $accountConfirmationSender
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer, RequestStack $requests): array
    {
        $this->formatInput(input: $input);
        $values = $input->getArrayCopy();
        $service = AvailableSso::SsoList[$values['service']];
        $setter = 'set' . $service;
        $setterId = $setter . 'Id';
        $setterToken = $setter . 'AccessToken';

        $viewer->{$setterId}(null);
        $viewer->{$setterToken}(null);

        if (isset($values['plainPassword']) && !$viewer->getPassword()) {
            $form = $this->formFactory->create(type: CreatePasswordFormType::class, data: null, options: [
                'csrf_protection' => false,
            ]);
            $form->submit(
                submittedData: [
                    'plainPassword' => $values['plainPassword'],
                ],
                clearMissing: false
            );
            if (!$form->isValid()) {
                $this->logger->error(message: __METHOD__ . ' : ' . (string) $form->getErrors(deep: true, flatten: false));

                return ['viewer' => $viewer, 'error' => 'user.password.not_valid'];
            }

            $this->logger->debug(message: __METHOD__ . ' : ' . (string) $form->isValid());
            $viewer->setPlainPassword(plainPassword: $values['plainPassword']);
            $this->publisher->publish(
                messageType: 'user.password',
                message: new Message(
                    body: json_encode(value: [
                        'userId' => $viewer->getId(),
                    ])
                )
            );

            if (AvailableSso::FRANCE_CONNECT === $values['service']) {
                $this->accountConfirmationSender->sendIfNeeded(user: $viewer);
            }
        }

        $request = $requests->getCurrentRequest();
        $redirectUrl = null;
        if (AvailableSso::FRANCE_CONNECT === $values['service']) {
            $viewer->setFirstname(firstname: null);
            $viewer->setLastname(lastname: null);
            $viewer->setAddress(address: null);
            $viewer->setAddress2(address2: null);
            $viewer->setCity(city: null);
            $viewer->setZipCode(zipCode: null);
            $viewer->setBirthPlace(birthPlace: null);
            $viewer->setDateOfBirth(dateOfBirth: null);
            $viewer->setGender(gender: null);
            if ($request) {
                $redirectUrl = $this->router->generate(
                    name: 'capco_profile_edit',
                    parameters: [],
                    referenceType: RouterInterface::ABSOLUTE_URL
                ) . '#account';

                if ($viewer->getFranceConnectIdToken()) {
                    FranceConnectLogoutHandler::storeAfterLogoutRedirectUrl(request: $request, redirectUrl: $redirectUrl);
                    $redirectUrl = $this->franceConnectLogoutHandler->getLogoutUrl(
                        user: $viewer,
                        postLogoutRedirectUrl: null,
                        request: $request
                    );
                }

                FranceConnectLogoutHandler::clearFranceConnectSession(request: $request);
            }
            $viewer->setFranceConnectIdToken(franceConnectIdToken: null);
        }

        $this->em->flush();

        return ['viewer' => $viewer, 'redirectUrl' => $redirectUrl];
    }
}
