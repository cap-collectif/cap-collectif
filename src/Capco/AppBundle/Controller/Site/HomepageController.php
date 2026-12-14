<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Enum\DeleteAccountType;
use Capco\AppBundle\GraphQL\Resolver\Query\QueryEventsResolver;
use Capco\AppBundle\Resolver\SectionResolver;
use Capco\AppBundle\Service\Encryptor;
use Capco\AppBundle\Service\ParticipationWorkflow\ParticipationCookieManager;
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
        private readonly QueryEventsResolver $eventsResolver,
        private readonly SectionResolver $sectionResolver,
        private readonly TranslatorInterface $translator,
        private readonly Encryptor $encryptor
    ) {}

    /**
     * @Route("/", name="app_homepage")
     */
    public function homepageAction(Request $request): Response
    {
        $afterLogoutRedirectUrl = FranceConnectLogoutHandler::consumeAfterLogoutRedirectUrl(request: $request);
        if (null !== $afterLogoutRedirectUrl) {
            return $this->redirect(url: $afterLogoutRedirectUrl);
        }

        $locale = $request->getLocale();
        $sections = $this->sectionResolver->getDisplayableEnabledOrdered();
        $eventsCount = $this->eventsResolver
            ->getEventsConnection(
                args: new Argument(rawArguments: ['isFuture' => true, 'first' => 0, 'locale' => $locale])
            )
            ->getTotalCount()
        ;

        $deleteType = $request->get(key: 'deleteType');

        if ($deleteType) {
            $flashBag = $this->get(id: 'session')->getFlashBag();
            if (DeleteAccountType::SOFT === $deleteType) {
                $flashBag->add(
                    'success',
                    $this->translator->trans(id: 'account-and-contents-anonymized')
                );
            } elseif (DeleteAccountType::HARD === $deleteType) {
                $flashBag->add('success', $this->translator->trans(id: 'account-and-contents-deleted'));
            }
        }

        $response = $this->render(view: '@CapcoApp/Homepage/homepage.html.twig', parameters: [
            'sections' => $sections,
            'eventsCount' => $eventsCount,
        ]);

        $this->addParticipationCookies(request: $request, response: $response);

        return $response;
    }

    private function addParticipationCookies(Request $request, Response $response): void
    {
        $participationCookies = $request->get(key: 'participationCookies');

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
