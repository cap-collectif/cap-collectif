<?php

namespace spec\Capco\AppBundle\Twig;

use Capco\AppBundle\Entity\Locale;
use Capco\AppBundle\Locale\DefaultLocaleCodeDataloader;
use Capco\AppBundle\Locale\PublishedLocalesDataloader;
use Capco\AppBundle\Toggle\Manager;
use Capco\AppBundle\Twig\BrowserLanguageRuntime;
use PhpSpec\ObjectBehavior;
use Symfony\Component\HttpFoundation\HeaderBag;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;

/**
 * @mixin BrowserLanguageRuntime
 */
class BrowserLanguageRuntimeSpec extends ObjectBehavior
{
    public function let(
        Manager $manager,
        PublishedLocalesDataloader $dataloader,
        DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader
    ): void {
        $this->beConstructedWith($manager, $dataloader, $defaultLocaleCodeDataloader);
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(BrowserLanguageRuntime::class);
    }

    public function it_get_browser_language_no_multi(
        Request $request,
        Manager $manager,
        DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader
    ): void {
        $request->attributes = new ParameterBag();
        $defaultLocaleCodeDataloader->__invoke()->willReturn('fr-FR');
        $manager->isActive(name: Manager::multilangue)->willReturn(false);
        $this->getBrowserLanguage(request: $request)->shouldReturn('fr-FR');
    }

    public function it_get_browser_language_with_cookie_en_GB(
        Request $request,
        Manager $manager,
        PublishedLocalesDataloader $dataloader
    ): void {
        $request->attributes = new ParameterBag();
        $request->get(key: '_locale')->willReturn(null);
        $request->getPathInfo()->willReturn(null);
        $request->getLocale()->willReturn('ja-JP');
        $request->cookies = new InputBag(parameters: ['locale' => 'en-GB']);
        $availableLocales = [
            new Locale(code: 'fr-FR', traductionKey: 'french'),
            new Locale(code: 'en-GB', traductionKey: 'english'),
            new Locale(code: 'es-ES', traductionKey: 'spanish'),
            new Locale(code: 'de-DE', traductionKey: 'deutsch'),
        ];
        $dataloader->__invoke(viewer: null)->willReturn($availableLocales);
        $manager->isActive(name: Manager::multilangue)->willReturn(true);
        $this->getBrowserLanguage(request: $request)->shouldReturn('en-GB');
    }

    public function it_get_browser_language_prioritizes_cookie_over_request_locale(
        Request $request,
        Manager $manager,
        PublishedLocalesDataloader $dataloader
    ): void {
        $request->attributes = new ParameterBag();
        $request->get(key: '_locale')->willReturn(null);
        $request->getPathInfo()->willReturn(null);
        $request->getLocale()->willReturn('en-GB');
        $request->cookies = new InputBag(parameters: ['locale' => 'fr-FR']);
        $dataloader
            ->__invoke(viewer: null)
            ->willReturn([
                new Locale(code: 'fr-FR', traductionKey: 'french'),
                new Locale(code: 'en-GB', traductionKey: 'english'),
            ])
        ;
        $manager->isActive(name: Manager::multilangue)->willReturn(true);

        $this->getBrowserLanguage(request: $request)->shouldReturn('fr-FR');
    }

    public function it_get_browser_language_without_cookie(
        Request $request,
        Manager $manager,
        PublishedLocalesDataloader $dataloader,
        DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader,
        HeaderBag $headerBag
    ): void {
        $request->attributes = new ParameterBag();
        $request->get(key: '_locale')->willReturn(null);
        $request->getPathInfo()->willReturn(null);
        $availableLocales = [
            new Locale(code: 'fr-FR', traductionKey: 'french'),
            new Locale(code: 'en-GB', traductionKey: 'english'),
            new Locale(code: 'es-ES', traductionKey: 'spanish'),
            new Locale(code: 'de-DE', traductionKey: 'deutsch'),
        ];

        $dataloader->__invoke(viewer: null)->willReturn($availableLocales);
        $manager->isActive(name: Manager::multilangue)->willReturn(true);
        $defaultLocaleCodeDataloader->__invoke()->willReturn('fr-FR');
        $request->getLocale()->willReturn('ja-JP');

        $request->cookies = new InputBag();
        $headerBag->set(
            key: 'Accept-Language',
            values: 'fr-FR,fr;q=0.9,ja;q=0.8,en-US;q=0.7,en;q=0.6,ja-JP;q=0.5,nl;q=0.4'
        );
        $request->headers = $headerBag;

        $this->getBrowserLanguage(request: $request)->shouldReturn('fr-FR');
    }

    public function it_get_browser_language_with_cookie_not_existing_locale(
        Request $request,
        Manager $manager,
        DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader,
        PublishedLocalesDataloader $dataloader,
        HeaderBag $headerBag
    ): void {
        $request->attributes = new ParameterBag();
        $request->get(key: '_locale')->willReturn(null);
        $request->getPathInfo()->willReturn(null);
        $availableLocales = [
            new Locale(code: 'fr-FR', traductionKey: 'french'),
            new Locale(code: 'en-GB', traductionKey: 'english'),
            new Locale(code: 'es-ES', traductionKey: 'spanish'),
            new Locale(code: 'de-DE', traductionKey: 'deutsch'),
        ];

        $dataloader->__invoke(viewer: null)->willReturn($availableLocales);
        $request->getLocale()->willReturn('ja-JP');
        $request->cookies = new InputBag(parameters: [
            // This locale unfortunately does not yet exist.
            'locale' => 'jp-EC',
        ]);
        $defaultLocaleCodeDataloader->__invoke()->willReturn('fr-FR');
        $headerBag->set(
            key: 'Accept-Language',
            values: 'fr-FR,fr;q=0.9,ja;q=0.8,en-US;q=0.7,en;q=0.6,ja-JP;q=0.5,nl;q=0.4'
        );
        $request->headers = $headerBag;

        $manager->isActive(name: Manager::multilangue)->willReturn(true);
        $this->getBrowserLanguage(request: $request)->shouldReturn('fr-FR');
    }

    public function it_get_browser_language_with_cookie_existing_locale_not_published(
        Request $request,
        DefaultLocaleCodeDataloader $defaultLocaleCodeDataloader,
        Manager $manager,
        PublishedLocalesDataloader $dataloader,
        HeaderBag $headerBag
    ): void {
        $request->attributes = new ParameterBag();
        $request->get(key: '_locale')->willReturn(null);
        $request->getPathInfo()->willReturn(null);
        $dataloader
            ->__invoke(viewer: null)
            ->willReturn([
                new Locale(code: 'fr-FR', traductionKey: 'french'),
                new Locale(code: 'en-GB', traductionKey: 'english'),
                new Locale(code: 'es-ES', traductionKey: 'spanish'),
                new Locale(code: 'de-DE', traductionKey: 'deutsch'),
            ])
        ;
        $request->getLocale()->willReturn('ja-JP');
        $request->cookies = new InputBag(parameters: [
            // This locale does exist but is not currently published in our platform
            'locale' => 'ja-JP',
        ]);
        $defaultLocaleCodeDataloader->__invoke()->willReturn('fr-FR');
        $headerBag->set(
            key: 'Accept-Language',
            values: 'fr-FR,fr;q=0.9,ja;q=0.8,en-US;q=0.7,en;q=0.6,ja-JP;q=0.5,nl;q=0.4'
        );
        $request->headers = $headerBag;

        $manager->isActive(name: Manager::multilangue)->willReturn(true);
        $this->getBrowserLanguage(request: $request)->shouldReturn('fr-FR');
    }
}
