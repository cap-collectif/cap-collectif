<?php

namespace Capco\UserBundle\Handler;

use Capco\AppBundle\Entity\SSO\CASSSOConfiguration;
use Capco\AppBundle\Repository\CASSSOConfigurationRepository;
use phpCAS;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Used for any case server manipulation.
 * Sequence diagram: https://unicon.github.io/cas/4.2.x/protocol/CAS-Protocol.html.
 *
 * Class CasHandler
 */
class CasHandler
{
    private readonly ?CASSSOConfiguration $configuration;

    public function __construct(
        private readonly SessionInterface $session,
        private readonly LoggerInterface $logger,
        CASSSOConfigurationRepository $repository,
        private readonly string $environment
    ) {
        $this->configuration = $repository->findOneBy(criteria: []);
    }

    /**
     * build connection to CAS server and login user.
     */
    public function login(string $destination): Response
    {
        $this->setupLogging();
        $this->initializeClient();

        if ('dev' === $this->environment || 'test' === $this->environment) {
            // THIS SETTING IS NOT RECOMMENDED FOR PRODUCTION.
            // VALIDATING THE CAS SERVER IS CRUCIAL TO THE SECURITY OF THE CAS PROTOCOL!
            \phpCAS::setNoCasServerValidation();
        } else {
            // Set the certificate of the CAS server CA and if the CN should be properly verified, Example: certificate path (/path/to/vtca_cachain.pem)
            \phpCAS::setCasServerCACert(cert: $this->getConfiguration()->getCasCertificateFile());
        }

        // Check CAS authentication
        $auth = \phpCAS::checkAuthentication();
        if (!$auth) {
            // Force CAS authentication
            \phpCAS::forceAuthentication();
        }

        // Get returned attributes by CAS server, not used as specified at time of code writing !
        // $attributes = phpCAS::getAttributes();

        // Put returned login in session for reuse in authentication process
        $this->session->set(name: 'cas_login', value: \phpCAS::getUser());

        // Redirect to given destination
        return $this->redirect(url: $destination);
    }

    /**
     * build connection to cas server and logout user.
     */
    public function logout(string $destination): void
    {
        $this->setupLogging();
        $this->initializeClient();

        // Clear session, disconnect user from application
        $this->session->clear();

        // Logout from CAS server, disconnect user from CAS server and redirect to given destination
        \phpCAS::logoutWithRedirectService(service: $destination);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return new RedirectResponse(url: $url, status: $status);
    }

    private function setupLogging(): void
    {
        if ('dev' === $this->environment) {
            // Enable debugging for dev environment only
            \phpCAS::setLogger(logger: $this->logger);
            // Enable verbose error messages. Disable it in production!
            \phpCAS::setVerbose(verbose: true);
        }
    }

    private function initializeClient(): void
    {
        if (!\phpCAS::isInitialized()) {
            $serverURL = $this->getServerUrlParts();

            // Initialize phpCAS
            \phpCAS::client(
                server_version: $this->getVersion(),
                server_hostname: $serverURL['host'],
                server_port: (int) $serverURL['port'],
                server_uri: $serverURL['path']
            );
        }
    }

    private function getVersion(): string
    {
        $versions = [
            1 => CAS_VERSION_1_0,
            2 => CAS_VERSION_2_0,
            3 => CAS_VERSION_3_0,
        ];

        return $versions[$this->getConfiguration()->getCasVersion()];
    }

    private function getServerUrlParts(): array
    {
        $serverUrl = $this->getConfiguration()->getCasServerUrl();
        $defaultPort = 'https' === parse_url(url: $serverUrl, component: \PHP_URL_SCHEME) ? 443 : 80;

        return [
            'host' => parse_url(url: $serverUrl, component: \PHP_URL_HOST),
            'port' => parse_url(url: $serverUrl, component: \PHP_URL_PORT) ?? $defaultPort,
            'path' => $this->normalizeServerPath(path: (string) parse_url(url: $serverUrl, component: \PHP_URL_PATH)),
        ];
    }

    private function normalizeServerPath(string $path): string
    {
        $trimmedPath = rtrim(string: $path, characters: '/');

        if ('' === $trimmedPath) {
            return '';
        }

        do {
            $pathWasUpdated = false;

            foreach (['/login', '/logout'] as $endpoint) {
                if (str_ends_with(haystack: $trimmedPath, needle: $endpoint)) {
                    $trimmedPath = substr(string: $trimmedPath, offset: 0, length: -\strlen(string: $endpoint));
                    $trimmedPath = rtrim(string: $trimmedPath, characters: '/');
                    $pathWasUpdated = true;
                }
            }
        } while ($pathWasUpdated && '' !== $trimmedPath);

        return $trimmedPath;
    }

    private function getConfiguration(): CASSSOConfiguration
    {
        if (null === $this->configuration) {
            throw new \RuntimeException(message: self::class . ' : configuration not found');
        }

        return $this->configuration;
    }
}
