<?php

declare(strict_types=1);

namespace Capco\Tests\Mailer;

use Capco\AdminBundle\Admin\SiteColorAdmin;
use Capco\AppBundle\Entity\CategoryImage;
use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCategory;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\SiteColor;
use Capco\AppBundle\Enum\AvailableProposalCategoryIcon;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalVoteConfirmationEmail;
use Capco\AppBundle\Provider\MediaProvider;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Renders the real email template and checks its translation keys, parameters, links and presentation.
 */
final class ProposalVoteConfirmationEmailTest extends MailerSnapshotCommandTestCase
{
    /** @dataProvider variants */
    public function testRendersTheConfirmation(string $action, string $voteType, string $object, bool $withEndDate, bool $withImage): void
    {
        $container = self::getContainer();
        foreach ([
            'color.btn.bg' => '#123456',
            'color.btn.primary.bg' => '#51486c',
            'color.btn.text' => '#abcdef',
            'color.link.default' => '#654321',
        ] as $key => $value) {
            $color = $this->entityManager->getRepository(SiteColor::class)->findOneBy(criteria: ['keyname' => $key]);
            $color->setValue($value)->setIsEnabled(true);
        }
        $this->entityManager->flush();
        $capture = $this->captureEmails();
        $proposal = $this->entityManager->find(className: Proposal::class, id: 'proposal2');
        $proposal->getForm()->setObjectType(objectType: $object);
        $proposal->setTitle(title: 'Une participation à confirmer');
        $proposal->setCategory(category: null);
        $proposal->setMedia(media: $withImage ? $this->entityManager->find(className: Media::class, id: 'media12') : null);
        $step = $proposal->getStep();
        $step->setActionButtonLabel(actionButtonLabel: $action);
        $step->setEndAt(endAt: $withEndDate ? new \DateTime(datetime: '2026-12-01') : null);
        $this->sendConfirmation(proposal: $proposal);

        self::assertCount(1, $capture->messages);
        $email = $capture->messages[0];
        $siteName = $container->get(id: SiteParameterResolver::class)->getValue('global.site.fullname');
        $siteParams = json_encode(value: ['siteName' => $siteName], flags: \JSON_THROW_ON_ERROR);
        self::assertSame('front.proposal-vote.confirmation-subject ' . $siteParams, $email->getSubject());
        $body = $email->getHtmlBody();
        self::assertIsString($body);
        $html = new Crawler(node: $body);
        $logo = $html->filter(selector: 'img')->first();
        self::assertSame($siteName, $logo->attr(attribute: 'alt'));
        self::assertStringContainsString('providerReferenceForLogo', $logo->attr(attribute: 'src'));
        self::assertSame('front.proposal-vote.confirmation-title', $html->filter(selector: 'h1')->text());
        self::assertStringContainsString('front.proposal-vote.confirmation-greeting', $html->text());
        $introParams = json_encode(value: [
            'projectTitle' => $step->getProject()->getTitle(),
            'voteType' => $voteType,
            'objectType' => $object,
        ], flags: \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('front.proposal-vote.confirmation-intro ' . $introParams, $html->text());
        $preview = $html->filter(selector: 'div[style*="mso-hide"]')->text();
        $previewParams = json_encode(value: [
            'projectTitle' => $step->getProject()->getTitle(),
            'stepTitle' => $step->getTitle(),
        ], flags: \JSON_THROW_ON_ERROR);
        self::assertStringStartsWith('front.proposal-vote.confirmation-preview ' . $previewParams, $preview);
        self::assertStringNotContainsString('front.proposal-vote.confirmation-cancel', $preview);
        $card = $html->filter(selector: 'table[style*="border:1px"]');
        self::assertSame('Une participation à confirmer', $card->filter(selector: 'td')->last()->text());
        self::assertStringNotContainsString($step->getProject()->getTitle(), $card->text());
        $image = $card->filter(selector: 'img');
        if ($withImage) {
            self::assertStringContainsString('email_vote_confirmation_card', $image->attr(attribute: 'src'));
            self::assertNull($image->ancestors()->first()->attr(attribute: 'bgcolor'));
        } else {
            self::assertSame('/image/email/proposal-placeholder-waves.png', parse_url(url: (string) $image->attr(attribute: 'src'), component: \PHP_URL_PATH));
            self::assertSame('#51486c', $image->ancestors()->first()->attr(attribute: 'bgcolor'));
        }
        $view = $html->filter(selector: 'a[href="https://capco.test/proposal/email-contract"]');
        self::assertSame('front.proposal-vote.confirmation-view ' . json_encode(value: ['objectType' => $object], flags: \JSON_THROW_ON_ERROR), $view->text());
        self::assertStringContainsString('background-color:#123456', $view->attr(attribute: 'style'));
        self::assertStringContainsString('color:#abcdef', $view->attr(attribute: 'style'));
        $cancel = $html->filter(selector: 'a[href*="/proposal-vote/cancel?"]');
        self::assertSame('front.proposal-vote.confirmation-cancel ' . json_encode(value: ['voteType' => $voteType], flags: \JSON_THROW_ON_ERROR), $cancel->text());
        self::assertStringContainsString('color:#654321', $cancel->attr(attribute: 'style'));
        self::assertStringContainsString('background-color:#F7F7F8', $cancel->ancestors()->first()->attr(attribute: 'style'));
        if ($withEndDate) {
            $deadlineParams = json_encode(value: ['voteType' => $voteType, 'endDate' => '1er décembre 2026'], flags: \JSON_THROW_ON_ERROR);
            self::assertStringContainsString('front.proposal-vote.confirmation-cancel-until-date ' . $deadlineParams, $html->text());
        } else {
            $deadlineParams = json_encode(value: ['voteType' => $voteType], flags: \JSON_THROW_ON_ERROR);
            self::assertStringContainsString('front.proposal-vote.confirmation-cancel-while-open ' . $deadlineParams, $html->text());
        }
        self::assertStringContainsString('front.proposal-vote.confirmation-footer ' . $siteParams, $html->text());
        self::assertStringContainsString('email.propulsed.by', $html->text());
        self::assertGreaterThanOrEqual(2, $html->filter(selector: 'p[style*="text-align:center"]')->count());
    }

    /** @return iterable<string, array{string, string, string, bool, bool}> */
    public static function variants(): iterable
    {
        foreach (['VOTE' => 'vote', 'SUPPORT' => 'support', 'SIGN' => 'sign'] as $action => $voteType) {
            foreach (['proposal', 'petition'] as $object) {
                foreach ([false, true] as $withEndDate) {
                    yield "{$action}-{$object}-" . (int) $withEndDate => [$action, $voteType, $object, $withEndDate, $withEndDate];
                }
            }
        }
    }

    /** @dataProvider coverVariants */
    public function testRendersTheProposalOrCategoryCover(
        ?string $proposalImageId,
        ?string $categoryImageId,
        ?string $categoryIcon,
        string $expectedImageReference,
        ?string $expectedBackgroundColor,
    ): void {
        $proposal = $this->entityManager->find(className: Proposal::class, id: 'proposal2');
        $category = (new ProposalCategory())->setColor(color: '#306830')->setIcon(icon: $categoryIcon);
        if (null !== $categoryImageId) {
            $image = $this->entityManager->find(className: Media::class, id: $categoryImageId);
            $category->setCategoryImage(categoryImage: (new CategoryImage())->setImage(image: $image));
        }
        $proposal->setCategory(category: $category);
        $proposal->setMedia(media: null !== $proposalImageId ? $this->entityManager->find(className: Media::class, id: $proposalImageId) : null);

        $capture = $this->captureEmails();
        $this->sendConfirmation(proposal: $proposal);

        $body = $capture->messages[0]->getHtmlBody();
        self::assertIsString($body);
        $html = new Crawler(node: $body);
        $card = $html->filter(selector: 'table[style*="border:1px"]');
        $imageUrl = $card->filter(selector: 'img')->attr(attribute: 'src');
        self::assertIsString($imageUrl);
        self::assertStringContainsString($expectedImageReference, $imageUrl);
        self::assertSame(
            $expectedBackgroundColor,
            $card->filter(selector: 'td[bgcolor]')->extract(attributes: ['bgcolor'])[0] ?? null,
        );

        if (null === $expectedBackgroundColor) {
            self::assertStringContainsString('/media/cache/email_vote_confirmation_card/', $imageUrl);
            $request = Request::create(uri: $imageUrl);
            $request->setSession(session: new Session(storage: new MockArraySessionStorage()));
            $response = self::$kernel->handle(request: $request);
            self::assertSame(200, $response->getStatusCode());
            self::assertSame('image/png', $response->headers->get(key: 'Content-Type'));
            self::assertInstanceOf(BinaryFileResponse::class, $response);
            $file = $response->getFile()->getPathname();
            self::assertSame("\x89PNG\r\n\x1a\n", file_get_contents(filename: $file, length: 8));
            $dimensions = getimagesize(filename: $file);
            self::assertIsArray($dimensions);
            self::assertSame([240, 160, \IMAGETYPE_PNG], \array_slice(array: $dimensions, offset: 0, length: 3));
            if (str_ends_with(haystack: $expectedImageReference, needle: '.svg')) {
                self::assertGreaterThan(1, (new \Imagick(files: $file))->getImageColors());
            }
        }
    }

    /** @return iterable<string, array{?string, ?string, ?string, string, ?string}> */
    public static function coverVariants(): iterable
    {
        yield 'proposal image takes precedence' => ['media12', 'media-agriculture', AvailableProposalCategoryIcon::TREE, 'providerReferenceForLogo', null];

        yield 'proposal SVG takes precedence' => ['media-agriculture', 'media13', AvailableProposalCategoryIcon::TREE, 'providerReference30.svg', null];

        yield 'category SVG takes precedence over icon' => [null, 'media-agriculture', AvailableProposalCategoryIcon::TREE, 'providerReference30.svg', null];

        yield 'category JPEG takes precedence over icon' => [null, 'media13', AvailableProposalCategoryIcon::TREE, 'providerReference14', null];

        yield 'category color and icon' => [null, null, AvailableProposalCategoryIcon::TREE, '/image/email/category/tree.png', '#306830'];

        yield 'category color without icon' => [null, null, null, '/image/email/proposal-placeholder-waves.png', '#306830'];
    }

    /** @dataProvider unavailableCoverVariants */
    public function testUsesColoredWavesWhenTheCoverCannotBePrepared(bool $withInvalidFile): void
    {
        $proposal = $this->entityManager->find(className: Proposal::class, id: 'proposal2');
        $proposal->setCategory(category: (new ProposalCategory())->setColor(color: '#306830'));
        $id = bin2hex(string: random_bytes(length: 8));
        $media = (new Media())->setId(id: $id)->setContext(context: 'default')->setProviderReference(providerReference: $id . '.svg');
        $proposal->setMedia(media: $media);

        $provider = self::getContainer()->get(id: MediaProvider::class);
        $source = null;
        if ($withInvalidFile) {
            $source = $provider->getOrGenerateReferenceFile(media: $media);
        }

        try {
            $source?->setContent(content: '<svg xmlns="http://www.w3.org/2000/svg"><');
            $capture = $this->captureEmails();
            $this->sendConfirmation(proposal: $proposal);

            self::assertCount(1, $capture->messages);
            $body = $capture->messages[0]->getHtmlBody();
            self::assertIsString($body);
            $html = new Crawler(node: $body);
            $card = $html->filter(selector: 'table[style*="border:1px"]');
            self::assertStringContainsString('/image/email/proposal-placeholder-waves.png', $card->filter(selector: 'img')->attr(attribute: 'src'));
            self::assertSame('#306830', $card->filter(selector: 'td[bgcolor]')->attr(attribute: 'bgcolor'));
        } finally {
            $source?->delete();
        }
    }

    /** @return iterable<string, array{bool}> */
    public static function unavailableCoverVariants(): iterable
    {
        yield 'missing original' => [false];

        yield 'invalid original' => [true];
    }

    public function testUsesTheCurrentPlatformPrimaryColorBetweenMessages(): void
    {
        $container = self::getContainer();
        $color = $this->entityManager->getRepository(SiteColor::class)->findOneBy(criteria: ['keyname' => 'color.btn.primary.bg']);
        $color->setValue(value: '#006CE0')->setIsEnabled(isEnabled: true);
        $this->entityManager->flush();
        $capture = $this->captureEmails();
        $fixture = $this->entityManager->find(className: Proposal::class, id: 'proposal2');
        $proposal = (new Proposal())->setProposalForm(proposalForm: $fixture->getForm())->setTitle(title: 'Pétition sans catégorie');
        $this->sendConfirmation(proposal: $proposal);

        $color->setValue(value: '#51486c');
        $this->entityManager->flush();
        $container->get(id: SiteColorAdmin::class)->postUpdate(object: $color);
        $container->get(id: 'services_resetter')->reset();
        $this->sendConfirmation(proposal: $proposal);

        self::assertCount(2, $capture->messages);
        $firstBody = $capture->messages[0]->getHtmlBody();
        $secondBody = $capture->messages[1]->getHtmlBody();
        self::assertIsString($firstBody);
        self::assertIsString($secondBody);
        $first = new Crawler(node: $firstBody);
        $second = new Crawler(node: $secondBody);
        self::assertSame('#006CE0', $first->filter(selector: 'table[style*="border:1px"] td[bgcolor]')->attr(attribute: 'bgcolor'));
        self::assertSame('#51486c', $second->filter(selector: 'table[style*="border:1px"] td[bgcolor]')->attr(attribute: 'bgcolor'));
    }

    private function sendConfirmation(Proposal $proposal): void
    {
        $participant = (new Participant())->setEmail(email: 'email-contract@example.com')->setLocale(locale: 'fr-FR');
        $vote = (new ProposalCollectVote())->setCollectStep(collectStep: $proposal->getStep())->setProposal(proposal: $proposal)->setParticipant(participant: $participant);
        self::getContainer()->get(id: MailerService::class)->createAndSendMessage(
            type: ProposalVoteConfirmationEmail::class,
            element: $vote,
            params: [
                'proposalUrl' => 'https://capco.test/proposal/email-contract',
                'cancellationUrl' => 'https://capco.test/proposal-vote/cancel?token=email-contract',
            ],
            recipient: $participant,
        );
    }
}
