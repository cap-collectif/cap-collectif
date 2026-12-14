<?php

declare(strict_types=1);

namespace Capco\Tests\Mailer;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\SiteColor;
use Capco\AppBundle\Mailer\MailerService;
use Capco\AppBundle\Mailer\Message\Proposal\ProposalVoteConfirmationEmail;
use Capco\AppBundle\SiteParameter\SiteParameterResolver;
use Capco\Tests\Command\MailerSnapshotCommandTestCase;
use Symfony\Component\DomCrawler\Crawler;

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
        $proposal->setMedia(media: $withImage ? $this->entityManager->find(className: Media::class, id: 'media12') : null);
        $step = $proposal->getStep();
        $step->setActionButtonLabel(actionButtonLabel: $action);
        $step->setEndAt(endAt: $withEndDate ? new \DateTime(datetime: '2026-12-01') : null);
        $participant = (new Participant())->setEmail(email: 'email-contract@example.com')->setLocale(locale: 'fr-FR');
        $vote = (new ProposalCollectVote())->setCollectStep(collectStep: $step)->setProposal(proposal: $proposal)->setParticipant(participant: $participant);
        $container->get(id: MailerService::class)->createAndSendMessage(ProposalVoteConfirmationEmail::class, $vote, [
            'proposalUrl' => 'https://capco.test/proposal/email-contract',
            'cancellationUrl' => 'https://capco.test/proposal-vote/cancel?token=email-contract',
        ], $participant);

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
            self::assertStringContainsString('default_blockHeader', $image->attr(attribute: 'src'));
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
}
