<?php

namespace Capco\UserBundle\Security\Core\User;

use Capco\AppBundle\Cache\RedisCache;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Exception\FranceConnectAuthenticationException;
use Capco\AppBundle\GraphQL\Mutation\GroupMutation;
use Capco\AppBundle\Repository\FranceConnectSSOConfigurationRepository;
use Capco\AppBundle\Utils\Canonicalizer;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\FranceConnect\FranceConnectOptionsModifier;
use Capco\UserBundle\FranceConnect\FranceConnectResourceOwner;
use Capco\UserBundle\Handler\UserInvitationHandler;
use Capco\UserBundle\OpenID\OpenIDExtraMapper;
use Capco\UserBundle\OpenID\OpenIDResourceOwner;
use Capco\UserBundle\Repository\UserRepository;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use HWI\Bundle\OAuthBundle\Connect\AccountConnectorInterface;
use HWI\Bundle\OAuthBundle\OAuth\Response\UserResponseInterface;
use HWI\Bundle\OAuthBundle\OAuth\State\State;
use HWI\Bundle\OAuthBundle\Security\Core\User\OAuthAwareUserProviderInterface;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Cache\CacheItem;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class OauthUserProvider implements OAuthAwareUserProviderInterface, AccountConnectorInterface
{
    private bool $isNewUser = false;

    /**
     * @var array<string, string>
     */
    private array $properties = ['identifier' => 'id'];

    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        protected OpenIDExtraMapper $extraMapper,
        private readonly Indexer $indexer,
        array $properties,
        private readonly GroupMutation $groupMutation,
        private readonly FranceConnectSSOConfigurationRepository $franceConnectSSOConfigurationRepository,
        private readonly LoggerInterface $logger,
        private readonly UserInvitationHandler $userInvitationHandler,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RequestStack $requestStack,
        private readonly RedisCache $redisCache,
        private readonly TranslatorInterface $translator,
        private readonly RouterInterface $router,
        private readonly SsoUsernameGenerator $usernameGenerator,
        private readonly string $instanceName
    ) {
        $this->properties = array_merge($this->properties, $properties);
    }

    public function connect(UserInterface $user, UserResponseInterface $response): void
    {
        if ($response->getResourceOwner() instanceof FranceConnectResourceOwner) {
            try {
                $this->verifyFranceConnectResponse(response: $response);
            } catch (FranceConnectAuthenticationException) {
                return;
            }
        }

        $email = $this->isCatpInstance()
            ? ($this->getCatpEmailFromResponse(response: $response) ?: $response->getUsername())
            : ($response->getEmail() ?: $response->getUsername());
        // on connect - get the access token and the user ID
        $service = $response->getResourceOwner()->getName();
        $setter = 'set' . ucfirst(string: $service);
        $setterId = 'openid' === $service ? $setter : $setter . 'Id';
        $setterToken = $setter . 'AccessToken';
        $accessToken = $this->resolveAccessToken(response: $response);

        if ('franceconnect' === $service && $user instanceof User) {
            $userInfoData = $response->getData();
            $emailFromFranceConnect = $userInfoData['email'] ?? null;
            $idToken = $response->getOAuthToken()->getRawToken()['id_token'] ?? null;
            $request = $this->requestStack->getCurrentRequest();

            if (
                null !== $user->getEmail()
                && null !== $emailFromFranceConnect
                && Canonicalizer::canonicalizeString(string: $emailFromFranceConnect) !== Canonicalizer::canonicalizeString(string: $user->getEmail())
            ) {
                if ($request) {
                    $homepageUrl = $this->router->generate(name: 'app_homepage', parameters: [], referenceType: RouterInterface::ABSOLUTE_URL);
                    $profileUrl = $this->router->generate(name: 'capco_profile_edit', parameters: [], referenceType: RouterInterface::ABSOLUTE_URL) . '#account';
                    FranceConnectLogoutHandler::storeImmediateFranceConnectSession(
                        request: $request,
                        idToken: \is_string(value: $idToken) ? $idToken : '',
                        postLogoutRedirectUrl: $homepageUrl
                    );
                    FranceConnectLogoutHandler::storeAfterLogoutRedirectUrl(request: $request, redirectUrl: $profileUrl);
                }
                $this->requestStack
                    ->getSession()
                    ->getFlashBag()
                    ->add('danger', $this->translator->trans(id: 'france-connect-error-retrieving-user-info'))
                ;

                return;
            }
        }

        // we "disconnect" previously connected users
        if (null !== ($previousUser = $this->findUser(response: $response, email: $email))) {
            $previousUser->{$setterId}(null);
            $previousUser->{$setterToken}(null);
            $this->entityManager->flush();
        }

        // we connect current user
        $user->{$setterId}($response->getUsername());
        $user->{$setterToken}($accessToken);
        if ('franceconnect' === $service && $user instanceof User) {
            $fcConfig = $this->franceConnectSSOConfigurationRepository->find(id: 'franceConnect');
            $this->mapFranceConnectData(user: $user, userResponse: $response, allowedData: $fcConfig->getAllowedData());
            $idToken = $response->getOAuthToken()->getRawToken()['id_token'] ?? null;
            $user->setFranceConnectIdToken(franceConnectIdToken: $idToken);
            $request = $this->requestStack->getCurrentRequest();
            if ($request && \is_string(value: $idToken) && '' !== $idToken) {
                FranceConnectLogoutHandler::storeFranceConnectSession(
                    request: $request,
                    idToken: $idToken
                );
            }
        }
        $this->entityManager->flush();
    }

    public function loadUserByOAuthUserResponse(UserResponseInterface $response): UserInterface
    {
        $ressourceOwner = $response->getResourceOwner();

        if ($ressourceOwner instanceof FranceConnectResourceOwner) {
            $this->verifyFranceConnectStateAndNonce(response: $response);
        }

        $serviceName = $ressourceOwner->getName();
        $viewer = $this->tokenStorage->getToken()
            ? $this->tokenStorage->getToken()->getUser()
            : null;

        $user = $this->getUser(response: $response, viewer: $viewer);
        $this->entityManager->flush();
        if ($this->isNewUser) {
            $this->indexer->index(entityFQN: ClassUtils::getClass(object: $user), identifier: $user->getId());
            $this->indexer->finishBulk();
        }
        $this->groupMutation->createAndAddUserInGroup(user: $user, groupName: 'SSO');
        $this->groupMutation->createAndAddUserInGroup(user: $user, groupName: 'SSO ' . $serviceName);

        return $user;
    }

    /**
     * https://partenaires.franceconnect.gouv.fr/fcp/fournisseur-service#identite-pivot.
     */
    public function mapFranceConnectData(
        User $user,
        UserResponseInterface $userResponse,
        array $allowedData
    ): User {
        $userInfoData = $userResponse->getData();
        $firstName = (string) ($userInfoData['given_name'] ?? '');
        $imported = $user->getFranceConnectData();
        foreach (['given_name' => 'setFirstname', 'family_name' => 'setLastname', 'preferred_username' => 'setUsageLastname'] as $claim => $setter) {
            if (!empty($allowedData[$claim]) && isset($userInfoData[$claim]) && \is_string(value: $userInfoData[$claim]) && '' !== $userInfoData[$claim]) {
                $user->{$setter}($userInfoData[$claim]);
                $imported[] = $claim;
            }
        }

        if (!empty($allowedData['birthdate']) && !empty($userInfoData['birthdate'])) {
            $birthday = \DateTime::createFromFormat(format: '!Y-m-d', datetime: $userInfoData['birthdate']);
            if ($birthday && $birthday->format(format: 'Y-m-d') === $userInfoData['birthdate']) {
                $user->setDateOfBirth(dateOfBirth: $birthday);
                $imported[] = 'birthdate';
            }
        }
        $user->setFranceConnectData(franceConnectData: array_values(array: array_unique(array: $imported)));
        if (!empty($allowedData['birthplace'])) {
            if (!empty($userInfoData['birthplace'])) {
                $user->setBirthPlace(birthPlace: $userInfoData['birthplace']);
            }
        }
        if (!empty($allowedData['gender'])) {
            $gender = 'o';

            if ('female' === $userInfoData['gender']) {
                $gender = 'f';
            }
            if ('male' === $userInfoData['gender']) {
                $gender = 'm';
            }
            $user->setGender(gender: $gender);
        }
        if (!empty($allowedData['email']) && !$user->getEmail()) {
            $user->setEmail(email: $userInfoData['email']);
        }

        if (!$user->getUsername()) {
            if (!empty($allowedData['preferred_username']) && !empty($userInfoData['preferred_username'])) {
                $user->setUsername(username: $userInfoData['preferred_username']);
            } else {
                $user->setUsername(username: $userInfoData['family_name'] . ' ' . $firstName);
            }
        }

        return $user;
    }

    /**
     * @throws FranceConnectAuthenticationException
     */
    public function verifyFranceConnectResponse(UserResponseInterface $response): void
    {
        $responseData = $response->getData();
        $service = $response->getResourceOwner()->getName();

        if ($responseData && isset($responseData['status']) && 'fail' === $responseData['status']) {
            $errorMessage = $responseData['message'];

            switch ($errorMessage) {
                case 'token_not_found_or_expired':
                    $message = $this->translator->trans(
                        id: 'france-connect-expired-token',
                        parameters: ['n' => $response->getExpiresIn()],
                        domain: 'CapcoAppBundle'
                    );

                    break;

                default:
                    $this->logger->error(message: sprintf('Unexpected error while logging with "%service": "%s"', $service, $errorMessage));

                    $message = $this->translator->trans(id: 'france-connect-connection-error');
            }

            $this->requestStack->getSession()->getFlashBag()->add('danger', $message);

            throw new FranceConnectAuthenticationException(message: $this->translator->trans(id: 'france-connect-connection-error'));
        }
    }

    /**
     * @throws FranceConnectAuthenticationException|InvalidArgumentException
     */
    public function verifyFranceConnectStateAndNonce(UserResponseInterface $response): void
    {
        $request = $this->requestStack->getCurrentRequest();
        $csrf = (new State(parameters: $request->query->get(key: 'state')))->getCsrfToken();
        $rawToken = $response->getOAuthToken()->getRawToken();
        $franceConnectJwtToken = $rawToken['id_token'];
        $tokenParts = explode(separator: '.', string: (string) $franceConnectJwtToken);
        $tokenPayload = json_decode(json: base64_decode(string: $tokenParts[1]), associative: true);
        $nonce = $tokenPayload['nonce'] ?? null;
        $this->requestStack->getSession()->remove(name: FranceConnectOptionsModifier::SESSION_FRANCE_CONNECT_STATE_KEY);

        /** * @var CacheItem $fcTokens  */
        $fcTokens = $this->redisCache
            ->getItem(key: FranceConnectOptionsModifier::REDIS_FRANCE_CONNECT_TOKENS_CACHE_KEY . '-' . $this->requestStack->getSession()->getId())
        ;

        if (!$fcTokens->isHit()) {
            // Redis token has expired or does not exist.
            $this->requestStack->getSession()->getFlashBag()->add(
                'danger',
                $this->translator->trans(
                    id: 'france-connect-connection-timeout',
                    parameters: ['n' => FranceConnectOptionsModifier::FRANCE_CONNECT_CONNECTION_MAX_TIME],
                    domain: 'CapcoAppBundle'
                )
            );

            throw new FranceConnectAuthenticationException(message: $this->translator->trans(id: 'france-connect-connection-error'));
        }

        $tokenData = $fcTokens->get();

        if ($tokenData['nonce'] !== $nonce || $tokenData['state'] !== $csrf) {
            // State or nonce are wrong: it might be a fraudulent attempt.
            $this->requestStack->getSession()->getFlashBag()->add(
                'danger',
                $this->translator->trans(id: 'france-connect-connection-error')
            );
            $this->logger->error(message: 'state or nonce token does not match the one given by the server');

            throw new FranceConnectAuthenticationException(message: $this->translator->trans(id: 'france-connect-connection-error'));
        }
    }

    private function findUser(UserResponseInterface $response, ?string $email = null): ?User
    {
        $accessToken = $this->resolveAccessToken(response: $response);
        $user = $this->userRepository->findByAccessTokenOrUsername(
            accessToken: $accessToken,
            accessId: $response->getUsername()
        );

        return !$user && $email ? $this->userRepository->findOneByCanonicalEmail(email: $email) : $user;
    }

    private function getUser(UserResponseInterface $response, ?User $viewer = null): User
    {
        $session = $this->requestStack->getSession();
        $invitationToken = $session->remove(name: UserInvitationHandler::SESSION_INVITATION_TOKEN);
        $resourceOwner = $response->getResourceOwner();
        $serviceName = $resourceOwner->getName();

        $email = $this->isCatpInstance()
            ? $this->getCatpEmailFromResponse(response: $response)
            : ($response->getEmail() ?? ($response->getData()['mail'] ?? ($response->getData()['email'] ?? null)));
        $ssoIsFacebookOrOpenId = \in_array(needle: $serviceName, haystack: ['facebook', 'openid']);

        if (!$email && !$ssoIsFacebookOrOpenId) {
            $email = $serviceName . '_' . $response->getUsername();
        }
        $user = $viewer instanceof User ? $viewer : $this->findUser(response: $response, email: $email);

        $username = $user?->getUsername() ?? $this->getUsername(response: $response);

        if (null === $user) {
            $this->isNewUser = true;
            $user = new User();
            $user->setUsername(username: $username);
            $user->setEmail(email: $email);
            $user->setEnabled(enabled: true);
            $this->userInvitationHandler->handleSsoInvitation(user: $user, token: \is_string(value: $invitationToken) ? $invitationToken : null);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }

        $setter = 'set' . ucfirst(string: $serviceName);
        $setterId = 'openid' === $serviceName ? $setter : $setter . 'Id';
        $setterToken = $setter . 'AccessToken';
        $accessToken = $this->resolveAccessToken(response: $response);

        if ('openid' === $serviceName && $resourceOwner instanceof OpenIDResourceOwner) {
            $needMapping
                = $this->isNewUser || $resourceOwner->isRefreshingUserInformationsAtEveryLogin();
            if ($needMapping) {
                $user->setUsername(username: $username);
                $user->setEmail(email: $email);
                $this->extraMapper->map(user: $user, response: $response);
            }
        }
        if ('franceconnect' === $serviceName) {
            $fcConfig = $this->franceConnectSSOConfigurationRepository->find(id: 'franceConnect');
            $user = $this->mapFranceConnectData(user: $user, userResponse: $response, allowedData: $fcConfig->getAllowedData());
            $idToken = $response->getOAuthToken()->getRawToken()['id_token'] ?? null;
            $user->setFranceConnectIdToken(franceConnectIdToken: $idToken);
            $request = $this->requestStack->getCurrentRequest();
            if ($request && \is_string(value: $idToken) && '' !== $idToken) {
                FranceConnectLogoutHandler::storeFranceConnectSession(
                    request: $request,
                    idToken: $idToken
                );
            }
        }

        $user->{$setterId}($response->getUsername());
        $user->{$setterToken}($accessToken);

        return $user;
    }

    private function resolveAccessToken(UserResponseInterface $response): ?string
    {
        $resourceOwner = $response->getResourceOwner();

        if ($resourceOwner instanceof OpenIDResourceOwner) {
            $oAuthToken = $response->getOAuthToken();
            if (null !== $oAuthToken) {
                $rawToken = $oAuthToken->getRawToken();
                if (\is_array(value: $rawToken)) {
                    return $resourceOwner->resolveAccessToken(accessToken: $rawToken);
                }
            }
        }

        return $response->getAccessToken();
    }

    private function getUsername(UserResponseInterface $response): string
    {
        $nickname = $response->getNickname();

        if ($nickname) {
            return trim(string: $nickname);
        }

        $firstName = $response->getFirstName();
        $lastName = $response->getLastName();

        if (!$firstName || !$lastName) {
            return '';
        }

        if (str_contains(haystack: $this->instanceName, needle: 'occitanie')) {
            return $this->usernameGenerator->fromInitials(firstName: $firstName, lastName: $lastName);
        }

        return trim(string: "{$firstName} {$lastName}");
    }

    private function isCatpInstance(): bool
    {
        return 'catp' === $this->instanceName;
    }

    private function getCatpEmailFromResponse(UserResponseInterface $response): ?string
    {
        $data = $response->getData();
        $data = \is_array(value: $data) ? $data : [];

        $candidateEmails = [
            $response->getEmail(),
            $data['mail'] ?? null,
            $data['email'] ?? null,
            $data['other email'] ?? null,
            $data['other_email'] ?? null,
        ];

        foreach ($candidateEmails as $candidateEmail) {
            if (\is_string(value: $candidateEmail) && '' !== trim(string: $candidateEmail)) {
                return trim(string: $candidateEmail);
            }
        }

        return null;
    }
}
