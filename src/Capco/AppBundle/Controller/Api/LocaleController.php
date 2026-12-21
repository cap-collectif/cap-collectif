<?php

namespace Capco\AppBundle\Controller\Api;

use Capco\AppBundle\GraphQL\Mutation\Locale\SetUserDefaultLocaleMutation;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\PageRepository;
use Capco\AppBundle\Router\DefaultPatternGenerationStrategy;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class LocaleController extends AbstractController
{
    public function __construct(
        private readonly LocaleRepository $localeRepository,
        private readonly PageRepository $pageRepository,
        private readonly RouterInterface $router,
        private readonly SetUserDefaultLocaleMutation $userDefaultLocaleMutation,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @Route("/api/change-locale/{localeCode}", name="change_locale", defaults={"_feature_flags" = "multilangue"})
     */
    public function setUserLocale(Request $request, string $localeCode): JsonResponse
    {
        $user = $this->getUser();

        $requestBody = json_decode(json: $request->getContent(), associative: true);
        // Optional: allow clients to send the current path so we can return a locale-prefixed URL.
        $currentPath = $requestBody['currentPath'] ?? null;
        $routeName = $requestBody['routeName'] ?? null;
        $params = $requestBody['routeParams'] ?? [];

        $keptParams = $params['_route_params'] ?? [];

        if (null !== $user) {
            $this->userDefaultLocaleMutation->setUserDefaultLocale(user: $user, code: $localeCode);
        } else {
            $this->checkLocaleIsPublished(localeCode: $localeCode);
        }
        self::updateRequestLocale(request: $request, localeCode: $localeCode);
        $redirectPath = $this->getRedirectPathFromCurrentPath(currentPath: $currentPath, localeCode: $localeCode);
        if (!$redirectPath) {
            if (!$routeName) {
                $routeName = 'app_homepage';
            }
            $keptParams['_locale'] = $localeCode;
            $this->handlePageSlug(routeName: $routeName, params: $keptParams);
            $redirectPath = $this->getRedirectPath(routeName: $routeName, params: $keptParams);
        }

        return new JsonResponse(data: [
            'locale' => $localeCode,
            'path' => $redirectPath,
        ]);
    }

    private function checkLocaleIsPublished(string $localeCode): void
    {
        if (!$this->localeRepository->isCodePublished(userLocaleCode: $localeCode)) {
            throw new BadRequestHttpException(message: "The locale with code {$localeCode} does not exist or is not enabled.");
        }
    }

    private static function updateRequestLocale(Request $request, string $localeCode): void
    {
        $request->setLocale(locale: $localeCode);
        $request->getSession()->set(name: '_locale', value: $localeCode);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function getRedirectPath(string $routeName, array $params): string
    {
        try {
            $redirectPath = $this->router->generate(name: $routeName, parameters: $params);
        } catch (\Exception $exception) {
            $this->logger->log(level: LogLevel::ERROR, message: $exception->getMessage());
            $redirectPath = $this->router->generate(name: 'app_homepage', parameters: [
                '_locale' => $params['_locale'],
            ]);
        }

        return $redirectPath;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function handlePageSlug(?string $routeName, array &$params): void
    {
        if (
            $routeName
            && isset($params['slug'], $params['_locale'])
            && 'app_page_show' === $routeName
        ) {
            if (!$this->handleCharterSlug(params: $params)) {
                $page = $this->pageRepository->getBySlug(slug: $params['slug']);
                if ($page && ($slug = $page->getSlug(locale: $params['_locale']))) {
                    $params['slug'] = $slug;
                }
            }
        }
    }

    /**
     * Charter is a particular case where we have to translate the slug.
     * Return true if slug matches a charter.
     *
     * @param array<string, mixed> $params
     */
    private function handleCharterSlug(array &$params): bool
    {
        foreach ($this->localeRepository->findPublishedLocales() as $locale) {
            $translation = $this->translator->trans(
                id: 'charter',
                parameters: [],
                domain: 'CapcoAppBundle',
                locale: $locale->getCode()
            );
            if ($params['slug'] === strtolower(string: $translation)) {
                $params['slug'] = strtolower(
                    string: $this->translator->trans(id: 'charter', parameters: [], domain: 'CapcoAppBundle', locale: $params['_locale'])
                );

                return true;
            }
        }

        return false;
    }

    private function getRedirectPathFromCurrentPath(?string $currentPath, string $localeCode): ?string
    {
        if (!\is_string(value: $currentPath) || '' === $currentPath) {
            return null;
        }

        $parsed = parse_url(url: $currentPath);
        if (false === $parsed) {
            return null;
        }
        $path = $parsed['path'] ?? '/';
        if ('' === $path) {
            $path = '/';
        }
        if ('/' !== $path[0]) {
            $path = '/' . ltrim(string: $path, characters: '/');
        }

        $prefixes = $this->getAvailableLocalePrefixes();
        $parts = array_values(array: array_filter(
            array: explode(separator: '/', string: $path),
            callback: static fn (string $value): bool => '' !== $value
        ));
        if (isset($parts[0]) && \in_array(needle: $parts[0], haystack: $prefixes, strict: true)) {
            array_shift(array: $parts);
        }

        $basePath = '/' . implode(separator: '/', array: $parts);
        if ('/' === $basePath) {
            $basePath = '';
        }
        $prefix = DefaultPatternGenerationStrategy::getLocalePrefix(locale: $localeCode);
        $localizedPath = '/' . $prefix . $basePath;

        if (isset($parsed['query']) && '' !== $parsed['query']) {
            $localizedPath .= '?' . $parsed['query'];
        }
        if (isset($parsed['fragment']) && '' !== $parsed['fragment']) {
            $localizedPath .= '#' . $parsed['fragment'];
        }

        return $localizedPath;
    }

    /**
     * @return string[]
     */
    private function getAvailableLocalePrefixes(): array
    {
        $prefixes = [];

        foreach ($this->localeRepository->findPublishedLocales() as $key => $locale) {
            $prefixes[$key] = DefaultPatternGenerationStrategy::getLocalePrefix(locale: $locale->getCode());
        }

        return array_values(array: array_unique(array: $prefixes));
    }
}
