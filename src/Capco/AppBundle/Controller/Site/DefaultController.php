<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Mailer\Message\MessagesList;
use Capco\AppBundle\Notifier\UserNotifier;
use Capco\AppBundle\Repository\CASSSOConfigurationRepository;
use Capco\AppBundle\Repository\SiteParameterRepository;
use Capco\UserBundle\Entity\User;
use Capco\UserBundle\Handler\CasHandler;
use Doctrine\ORM\NoResultException;
use Psr\Log\LoggerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Template;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DefaultController extends AbstractController
{
    /**
     * @Route("/login_check", name="login_check", options={"i18n" = false})
     */
    public function loginAction(Request $request, TokenStorageInterface $tokenStorage, LoggerInterface $logger, UserNotifier $notifier)
    {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->json(data: [
                'success' => false,
            ]);
        }

        if (!$user->isEmailConfirmed()) {
            $request->getSession()->invalidate();

            $tokenStorage->setToken();

            if ($user->getEmailConfirmationSentAt() > (new \DateTime())->modify(modifier: '- 1 minutes')) {
                $logger->warning(message: 'Email already sent less than a minute ago.');
            } else {
                $notifier->sendConfirmationEmailMessage(user: $user);
            }

            return $this->json(data: [
                'success' => false,
                'reason' => 'please-confirm-your-email-address-to-login',
            ]);
        }

        return $this->json(data: [
            'success' => true,
        ]);
    }

    /**
     * @Route("/login-saml", name="saml_login", options={"i18n" = false}, defaults={"_feature_flags" = "login_saml"})
     */
    public function loginSamlAction(Request $request)
    {
        return $this->redirect(url: $this->getSafeRedirectDestinationFromRequest(request: $request));
    }

    /**
     * @Route("/login-cas", name="cas_login", options={"i18n" = false}, defaults={"_feature_flags" = "login_cas"})
     */
    public function loginCasAction(
        Request $request,
        CASSSOConfigurationRepository $repository,
        CasHandler $casHandler
    ) {
        $configuration = $repository->findOneBy(criteria: []);
        if ($configuration && $configuration->isEnabled()) {
            return $casHandler->login(destination: $this->getSafeRedirectDestinationFromRequest(request: $request));
        }

        return $this->redirectToRoute(route: 'app_homepage');
    }

    /**
     * @Route("/cookies-page", name="app_cookies")
     *
     * @Template("@CapcoApp/Default/cookies.html.twig")
     */
    public function cookiesAction(
        Request $request,
        SiteParameterRepository $siteParameterRepository,
        TranslatorInterface $translator
    ): array {
        try {
            $siteParameterRepository->getValue(
                keyname: 'cookies-list',
                locale: $request->getLocale()
            );
        } catch (NoResultException) {
            throw $this->createNotFoundException(message: $translator->trans(id: 'page.error.not_found'));
        }

        return [];
    }

    /**
     * @Route("/privacy", name="app_privacy")
     *
     * @Template("@CapcoApp/Default/privacyPolicy.html.twig")
     *
     * @return array<string, string>
     */
    public function privacyPolicyAction(
        Request $request,
        SiteParameterRepository $siteParameterRepository,
        TranslatorInterface $translator
    ): array {
        try {
            $policy = $siteParameterRepository->getValue(
                keyname: 'privacy-policy',
                locale: $request->getLocale()
            );
        } catch (NoResultException) {
            throw $this->createNotFoundException(message: $translator->trans(id: 'page.error.not_found'));
        }

        return [
            'privacy' => html_entity_decode(string: (string) $policy),
        ];
    }

    /**
     * @Route("/legal", name="app_legal")
     *
     * @Template("@CapcoApp/Default/legalMentions.html.twig")
     *
     * @return array<string, string>
     */
    public function legalMentionsAction(
        Request $request,
        SiteParameterRepository $siteParameterRepository,
        TranslatorInterface $translator
    ): array {
        try {
            $legal = $siteParameterRepository->getValue(
                keyname: 'legal-mentions',
                locale: $request->getLocale()
            );
        } catch (NoResultException) {
            throw $this->createNotFoundException(message: $translator->trans(id: 'page.error.not_found'));
        }

        return [
            'legal' => html_entity_decode(string: (string) $legal),
        ];
    }

    /**
     * use this to integrate your email template
     * Only accessible in dev environment.
     *
     * @Route("/email/{messageType}", name="app_email", condition="'%kernel.environment%' === 'dev'")
     */
    public function emailAction(Request $request, string $messageType)
    {
        if (isset(MessagesList::MESSAGES_LIST[$messageType])) {
            $messager = MessagesList::MESSAGES_LIST[$messageType];
            // @phpstan-ignore capcoStyle.namedArguments (Some message classes accept no container parameter.)
            $data = $messager::mockData($this->container);

            return $this->render(view: MessagesList::TEMPLATE_LIST[$messageType], parameters: $data);
        }

        throw new NotFoundHttpException(message: "{$messageType} message doesnt exist");
    }

    /**
     * use this to integrate your pdf template
     * Only accessible in dev environment.
     *
     * @Route("/render_pdf/{messageType}", name="app_render_pdf", condition="'%kernel.environment%' === 'dev'")
     */
    public function renderPdfAction(Request $request, string $messageType = 'siret')
    {
        $str = '{   "entreprise":{
      "siren":"803377571",
      "capital_social":14000,
      "numero_tva_intracommunautaire":"FR12803377571",
      "forme_juridique":"SAS, société par actions simplifiée",
      "forme_juridique_code":"5710",
      "nom_commercial":"CAP COLLECTIF",
      "procedure_collective":false,
      "enseigne":null,
      "libelle_naf_entreprise":"Édition de logiciels système et de réseau",
      "naf_entreprise":"5829A",
      "raison_sociale":"CAP COLLECTIF",
      "siret_siege_social":"80337757100036",
      "code_effectif_entreprise":"12",
      "date_creation":1400191200,
      "nom":null,
      "prenom":null,
      "date_radiation":null,
      "categorie_entreprise":"PME",
      "tranche_effectif_salarie_entreprise":{
         "de":20,
         "a":49,
         "code":"12",
         "date_reference":"2018",
         "intitule":"20 à 49 salariés"
      },
      "mandataires_sociaux":[
         {
            "nom":"PEREIRA LAGE",
            "prenom":"CYRIL",
            "fonction":"PRESIDENT",
            "date_naissance":"1976-10-23",
            "date_naissance_timestamp":214873200,
            "dirigeant":true,
            "raison_sociale":"",
            "identifiant":"",
            "type":"PP"
         },
         {
            "nom":"",
            "prenom":"",
            "fonction":"COMMISSAIRE AUX COMPTES TITULAIRE",
            "date_naissance":"",
            "date_naissance_timestamp":0,
            "dirigeant":true,
            "raison_sociale":"KARILA AUDIT ET CONSEIL - SOCIETE A RESPONSABILITE LIMITEE",
            "identifiant":"529356198",
            "type":"PM"
         },
         {
            "nom":"",
            "prenom":"",
            "fonction":"COMMISSAIRE AUX COMPTES SUPPLEANT",
            "date_naissance":"",
            "date_naissance_timestamp":0,
            "dirigeant":true,
            "raison_sociale":"FI ABILITY - SOCIETE A RESPONSABILITE LIMITEE",
            "identifiant":"484880422",
            "type":"PM"
         }
      ],
      "etat_administratif":{
         "value":"A",
         "date_cessation":null
      }
   },
   "etablissement_siege":{
      "siege_social":true,
      "siret":"80337757100036",
      "naf":"5829A",
      "libelle_naf":"Édition de logiciels système et de réseau",
      "date_mise_a_jour":1598346799,
      "tranche_effectif_salarie_etablissement":{
         "de":20,
         "a":49,
         "code":"12",
         "date_reference":"2018",
         "intitule":"20 à 49 salariés"
      },
      "date_creation_etablissement":1519858800,
      "region_implantation":{
         "code":"11",
         "value":"Île-de-France"
      },
      "commune_implantation":{
         "code":"75112",
         "value":"Paris 12e Arrondissement"
      },
      "pays_implantation":{
         "code":"FR",
         "value":"FRANCE"
      },
      "diffusable_commercialement":true,
      "enseigne":null,
      "adresse":{
         "l1":"CAP COLLECTIF",
         "l2":null,
         "l3":null,
         "l4":"25 RUE CLAUDE TILLIER",
         "l5":null,
         "l6":"75012 PARIS 12",
         "l7":"FRANCE",
         "numero_voie":"25",
         "type_voie":"RUE",
         "nom_voie":"CLAUDE TILLIER",
         "complement_adresse":null,
         "code_postal":"75012",
         "localite":"PARIS 12",
         "code_insee_localite":"75112",
         "cedex":null
      },
      "etat_administratif":{
         "value":"A",
         "date_fermeture":null
      }
   },
   "gateway_error":false
}';

        $rcsKbis = '{
          "siren": "418166096",
          "date_immatriculation": "1998-03-27",
          "date_immatriculation_timestamp": 890953200,
          "date_extrait": "21 AVRIL 2017",
          "observations": [
            {
              "date": "2000-02-23",
              "date_timestamp": 951260400,
              "numero": "12197",
              "libelle": " LA SOCIETE NE CONSERVE AUCUNE ACTIVITE A SON ANCIEN SIEGE "
            },
            {
              "date": "2017-07-19",
              "date_timestamp": 951260400,
              "numero": "14127",
              "libelle": "AUGMENTATION DE CAPITAL"
            }
          ]
        };';

        $strToArray = json_decode(json: $str);
        $template = '@CapcoPDF/siretPdf.html.twig';
        if ('kbis' === $messageType) {
            $strToArray = json_decode(json: $rcsKbis);
            $template = '@CapcoPDF/kbisPdf.html.twig';
        }

        return $this->render(view: $template, parameters: ['data' => $strToArray]);
    }

    /**
     * Security check to allow only the platform URL.
     */
    private function getSafeRedirectDestinationFromRequest(Request $request): string
    {
        $destination = $request->query->get(key: '_destination');
        $homePageUrl = $this->generateUrl(route: 'app_homepage', parameters: [], referenceType: true);

        if (!$destination) {
            return $homePageUrl;
        }

        // Important security check to allow only redirect to an URL of this website.
        if (!str_contains(haystack: (string) $destination, needle: $homePageUrl)) {
            return $homePageUrl;
        }

        return $destination;
    }
}
