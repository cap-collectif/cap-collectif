<?php

namespace Capco\AppBundle\Service\ParticipationWorkflow;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Exception\RecentlySentException;
use Capco\AppBundle\FileSystem\ConfigFileSystem;
use Capco\AppBundle\Service\EmailRateLimiter;
use Capco\UserBundle\Authenticator\Dto\MagicLinkPayload;
use Capco\UserBundle\Authenticator\MagicLinkAuthenticator;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Http\RedirectUrlSanitizer;
use Doctrine\ORM\EntityManagerInterface;
use Firebase\JWT\JWT;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

class MagicLinkEmailSender
{
    public const DEFAULT = 'DEFAULT';
    public const ACCOUNT_DETECTED = 'ACCOUNT_DETECTED';

    public const EMAIL_RECENTLY_SENT = 'EMAIL_RECENTLY_SENT';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ConfigFileSystem $filesystem,
        private readonly RouterInterface $router,
        private readonly UserRepository $userRepository,
        private readonly Publisher $publisher,
        private readonly EmailRateLimiter $emailRateLimiter,
        private readonly KernelInterface $kernel,
        private readonly ParticipationCookieManager $participationCookieManager,
        private readonly RedirectUrlSanitizer $redirectUrlSanitizer
    ) {}

    /**
     * @return array{'errorCode': null|string, 'confirmationUrl': null|string}
     */
    public function send(string $email, string $redirectUrl, ?string $variant = self::DEFAULT): array
    {
        $user = $this->userRepository->findOneBy(criteria: ['email' => $email]);

        try {
            $this->rateLimit(email: $email);
        } catch (RecentlySentException) {
            return ['errorCode' => self::EMAIL_RECENTLY_SENT, 'confirmationUrl' => null];
        }

        if (!$user) {
            // we don't return any errors deliberately, in order to avoid the security breach that would allow someone to find out whether the email exists in the database
            return ['errorCode' => null, 'confirmationUrl' => null];
        }

        $username = $user->getUsername();
        $magicLinkUrl = $this->generateMagicLinkUrl(email: $email, username: $username, customRedirectUrl: $redirectUrl);

        $this->sendEmail(magicLinkUrl: $magicLinkUrl, email: $email, variant: $variant);
        $user->setMagicLinkSentAt(magicLinkSentAt: new \DateTime(datetime: 'now'));
        $this->em->flush();

        $confirmationUrl = null;
        if ('test' === $this->kernel->getEnvironment()) {
            $confirmationUrl = $magicLinkUrl;
        }

        return ['errorCode' => null, 'confirmationUrl' => $confirmationUrl];
    }

    private function rateLimit(string $email): void
    {
        $encodedEmail = base64_encode(string: $email);
        $cacheKey = "magic_link.email.{$encodedEmail}";
        $this->emailRateLimiter->rateLimit(cacheKey: $cacheKey);
    }

    private function generateMagicLinkUrl(string $email, string $username, ?string $customRedirectUrl): string
    {
        $participationCookies = $this->participationCookieManager->all();

        $privateKey = $this->filesystem->get(key: 'jwt/private.pem')->getContent();

        $redirectUrl = $customRedirectUrl ? $this->redirectUrlSanitizer->sanitize(url: $customRedirectUrl) : null;
        $redirectUrl ??= $this->router->generate(name: 'app_homepage', parameters: [], referenceType: UrlGeneratorInterface::ABSOLUTE_URL);

        $payload = (new MagicLinkPayload(email: $email, username: $username, redirect: $redirectUrl))->toArray();
        $token = JWT::encode(payload: $payload, key: $privateKey, alg: MagicLinkAuthenticator::JWT_ENCRYPTION_ALGORITHM);

        return $this->router
            ->generate(name: 'capco_magic_link', parameters: ['token' => $token, 'redirectUrl' => $redirectUrl, 'participationCookies' => $participationCookies], referenceType: UrlGeneratorInterface::ABSOLUTE_URL)
        ;
    }

    private function sendEmail(string $magicLinkUrl, string $email, string $variant = self::DEFAULT): void
    {
        $body = json_encode(value: [
            'magicLinkUrl' => $magicLinkUrl,
            'email' => $email,
            'variant' => $variant,
        ]);

        if (!$body) {
            return;
        }

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::MAGIC_LINK_EMAIL,
            message: new Message(
                body: $body
            )
        );
    }
}
