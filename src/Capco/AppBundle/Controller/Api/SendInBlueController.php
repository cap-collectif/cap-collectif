<?php

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\Entity\NewsletterSubscription;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class SendInBlueController extends AbstractController
{
    public function __construct(
        private readonly NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $sendInBlueSecret,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * configure web hook in https://my.sendinblue.com/advanced/webhook.
     *
     * @Route("/sendinblue/unsubscribe/{token}", name="sendinblue_unsubscribe", options={"i18n" = false}, methods={"POST"})
     */
    public function unsubscribeUserFromSendInBlueToApp(
        Request $request,
        string $token
    ): JsonResponse {
        if ($token !== $this->sendInBlueSecret) {
            $this->logger->error(message: sprintf('%s : wrong secret', __METHOD__));

            return $this->json(data: ['ACCESS_DENIED'], status: 403);
        }
        $parametersAsArray = json_decode(json: $request->getContent(), associative: true);

        if (!empty($parametersAsArray)) {
            $email = $parametersAsArray['email'] ?? null;
            $event = $parametersAsArray['event'] ?? null;
            if ('unsubscribe' !== $event || !$email) {
                $this->logger->error(message: sprintf('%s : bad event  %s ; ', __METHOD__, $event));

                return $this->json(
                    data: [
                        'NOK' => 'BAD_EVENT',
                    ],
                    status: 500
                );
            }

            /** @var NewsletterSubscription $email */
            $subscription = $this->newsletterSubscriptionRepository->findOneByEmail($email);
            if ($subscription) {
                $subscription->setIsEnabled(isEnabled: false);
                $this->entityManager->persist($subscription);
            }
            $user = $this->userRepository->findOneByEmail(email: $email);
            if (!$user instanceof User) {
                $this->logger->error(
                    message: sprintf('%s  : user with email %s not found', __METHOD__, $email)
                );
            }
            $user->setConsentInternalCommunication(consentInternalCommunication: false);
            $this->entityManager->persist($user);

            try {
                $this->entityManager->flush();
            } catch (\RuntimeException) {
                $this->logger->error(message: 'fail on save');

                return $this->json(data: ['KO' => true], status: 500);
            }

            return $this->json(data: ['OK' => true], status: 201);
        }

        return $this->json(data: [], status: 500);
    }
}
