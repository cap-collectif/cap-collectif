<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Enum\DeleteAccountType;
use Capco\AppBundle\Exception\ParticipantNotFoundException;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryEventsResolver;
use Capco\AppBundle\Resolver\SectionResolver;
use Capco\AppBundle\Service\Encryptor;
use Capco\AppBundle\Service\ParticipantHelper;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\BrowserLanguageRuntime;
use Capco\AppBundle\Twig\SiteParameterRuntime;
use Capco\AppBundle\Utils\RequestParameter;
use Capco\UserBundle\Security\Http\Logout\Handler\FranceConnectLogoutHandler;
use Overblog\GraphQLBundle\Definition\Argument;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class HomepageController extends Controller
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly Encryptor $encryptor,
        private readonly SiteParameterRuntime $siteParameters,
        private readonly Manager $featureFlags,
        private readonly SectionResolver $sectionResolver,
        private readonly QueryEventsResolver $eventsResolver,
        private readonly BrowserLanguageRuntime $browserLanguage,
        private readonly ParticipantHelper $participantHelper
    ) {}

    /**
     * @Route("/", name="app_homepage")
     */
    public function homepageAction(Request $request): Response
    {
        $context = $request->headers->get(key: 'X-Capco-Homepage-Context');

        // Varnish strips this header at ingress. Local Next.js connects across the Docker network.
        $internal = '127.0.0.1' === $request->server->get(key: 'REMOTE_ADDR')
            || \in_array(needle: $this->getParameter(name: 'kernel.environment'), haystack: ['dev', 'test'], strict: true);
        if ($internal && \in_array(needle: $context, haystack: ['notices', 'locale'], strict: true)) {
            $consumeNotices = 'notices' === $context;

            return $this->json(data: [
                'locale' => $request->getLocale(),
                'preferredLocale' => $this->featureFlags->isActive(name: Manager::multilangue)
                    ? $this->browserLanguage->getBrowserLanguage(request: $request)
                    : null,
                'isAuthenticated' => null !== $this->getUser(),
                'notices' => $consumeNotices && $request->hasPreviousSession() ? $request->getSession()->getFlashBag()->all() : [],
                'siteCode' => $this->siteParameters->getSiteParameterValue(key: 'global.site.embed_js'),
                'homepageCode' => $this->siteParameters->getSiteParameterValue(key: 'homepage.customcode'),
                'googleMapsApiKey' => $this->getParameter(name: 'google_map_public_key'),
            ], headers: ['Cache-Control' => 'private, no-store']);
        }

        $afterLogoutRedirectUrl = FranceConnectLogoutHandler::consumeAfterLogoutRedirectUrl(request: $request);
        if (null !== $afterLogoutRedirectUrl) {
            $response = $this->redirect(url: $afterLogoutRedirectUrl);
            $response->headers->set(key: 'Cache-Control', values: 'private, no-store');

            return $response;
        }

        if (
            RequestParameter::get(request: $request, key: 'participationCookies')
            || DeleteAccountType::isValid(value: RequestParameter::get(request: $request, key: 'deleteType'))
        ) {
            $this->addAccountNotice(request: $request);
            $parameters = $request->query->all();
            unset($parameters['participationCookies'], $parameters['deleteType']);
            $target = $request->getBaseUrl() . $request->getPathInfo();
            $response = $this->redirect(url: $parameters ? $target . '?' . http_build_query(data: $parameters) : $target);
            $response->headers->set(key: 'Cache-Control', values: 'private, no-store');
            $this->addParticipationCookies(request: $request, response: $response);

            return $response;
        }

        if (!$this->featureFlags->isActive(name: Manager::homepage_nextjs)) {
            $sections = $this->sectionResolver->getDisplayableEnabledOrdered();
            $eventsCount = $this->eventsResolver->getEventsConnection(args: new Argument(rawArguments: [
                'isFuture' => true,
                'first' => 0,
                'locale' => $request->getLocale(),
            ]))->getTotalCount();

            return $this->render(view: '@CapcoApp/Homepage/homepage.html.twig', parameters: [
                'sections' => $sections,
                'eventsCount' => $eventsCount,
            ], response: new Response(content: '', headers: ['Cache-Control' => 'private, no-store']));
        }

        $isAuthenticated = null !== $this->getUser();
        if (!$isAuthenticated && $request->cookies->has(key: ParticipationCookieManager::PARTICIPANT_COOKIE)) {
            try {
                $this->participantHelper->getParticipantByToken(token: $request->cookies->get(key: ParticipationCookieManager::PARTICIPANT_COOKIE));
            } catch (ParticipantNotFoundException) {
                // The browser must discard stale credentials before Next.js forwards its cookies to GraphQL.
                $target = $request->getBaseUrl() . $request->getPathInfo();
                $query = $request->getQueryString();
                $response = $this->redirect(url: null === $query ? $target : $target . '?' . $query);
                $response->headers->set(key: 'Cache-Control', values: 'private, no-store');
                $response->headers->clearCookie(name: ParticipationCookieManager::PARTICIPANT_COOKIE);
                $response->headers->clearCookie(name: ParticipationCookieManager::REPLY_COOKIE);

                return $response;
            }
        }

        return new Response(content: '', status: Response::HTTP_I_AM_A_TEAPOT, headers: [
            'X-Capco-Homepage-Identity' => sprintf('%s %d', $request->getLocale(), $isAuthenticated),
        ]);
    }

    private function addAccountNotice(Request $request): void
    {
        $message = match (RequestParameter::get(request: $request, key: 'deleteType')) {
            DeleteAccountType::SOFT => 'account-and-contents-anonymized',
            DeleteAccountType::HARD => 'account-and-contents-deleted',
            default => null,
        };

        if ($message) {
            $request->getSession()->getFlashBag()->add('success', $this->translator->trans(id: $message));
        }
    }

    private function addParticipationCookies(Request $request, Response $response): void
    {
        $participationCookies = RequestParameter::get(request: $request, key: 'participationCookies');

        if (!$participationCookies) {
            return;
        }

        $decryptedParticipationCookies = $this->encryptor->decryptData(encodedData: $participationCookies);
        $cookies = json_decode(json: $decryptedParticipationCookies, associative: true);

        $decryptedReplyCookie = ($cookies['replyCookie'] ?? null) ? $this->encryptor->decryptData(encodedData: $cookies['replyCookie']) : null;
        $decryptedParticipantCookie = ($cookies['participantCookie'] ?? null) ? $this->encryptor->decryptData(encodedData: $cookies['participantCookie']) : null;

        if ($decryptedReplyCookie) {
            $replyCookie = Cookie::create(name: ParticipationCookieManager::REPLY_COOKIE, value: $decryptedReplyCookie, expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $replyCookie);
        }

        if ($decryptedParticipantCookie) {
            $participantCookie = Cookie::create(name: ParticipationCookieManager::PARTICIPANT_COOKIE, value: $decryptedParticipantCookie, expire: (new \DateTime())->modify(modifier: '+1 year'), path: null, domain: null, secure: false, httpOnly: false);
            $response->headers->setCookie(cookie: $participantCookie);
        }
    }
}
