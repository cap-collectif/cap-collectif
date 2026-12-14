<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Interfaces\Trashable;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Resolver\UrlResolver;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class ModerationController extends Controller
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly TranslatorInterface $translator,
        private readonly Publisher $publisher
    ) {}

    /**
     * @Route("/moderate/{token}/reason/{reason}", name="moderate_contribution", options={"i18n" = false})
     */
    public function moderateAction(string $token, string $reason)
    {
        $contribution = $this->get(id: GlobalIdResolver::class)->resolveByModerationToken($token);

        $hiddenReasons = [
            'reporting.status.sexual',
            'reporting.status.offending',
            'infringement-of-rights',
            'reporting.status.spam',
        ];

        $visibleReasons = ['reporting.status.off_topic', 'moderation-guideline-violation'];

        if (
            !\in_array(needle: $reason, haystack: $visibleReasons, strict: true)
            && !\in_array(needle: $reason, haystack: $hiddenReasons, strict: true)
        ) {
            $this->logger->warning(message: 'Unknown trash reason: ' . $reason);

            throw new NotFoundHttpException(message: 'This trash reason is not available.');
        }

        $trashedReason = $this->translator->trans(id: $reason);

        $contribution
            ->setTrashedStatus(Trashable::STATUS_VISIBLE)
            ->setTrashedReason($trashedReason)
        ;
        $redirectUrl = $this->get(id: UrlResolver::class)->getObjectUrl($contribution, true);

        if (\in_array(needle: $reason, haystack: $hiddenReasons, strict: true)) {
            $contribution->setTrashedStatus(Trashable::STATUS_INVISIBLE);
            $redirectUrl = $this->get(id: 'router')->generate('app_project_show_trashed', [
                'projectSlug' => $contribution->getProject()->getSlug(),
            ]);
        }

        $this->get(id: 'doctrine.orm.default_entity_manager')->flush();

        if ($contribution instanceof Opinion) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::OPINION_TRASH,
                message: new Message(body: json_encode(value: ['opinionId' => $contribution->getId()]))
            );
        }

        if ($contribution instanceof Argument) {
            $this->publisher->publish(
                messageType: CapcoAppBundleMessagesTypes::ARGUMENT_TRASH,
                message: new Message(body: json_encode(value: ['argumentId' => $contribution->getId()]))
            );
        }

        // We create a session for flashBag
        $flashBag = $this->get(id: 'session')->getFlashBag();
        $flashBag->add('success', $this->getTrashMessage(contribution: $contribution));

        return $this->redirect(url: $redirectUrl);
    }

    private function getTrashMessage($contribution): string
    {
        $trashMessageKey = '';
        if ($contribution instanceof Opinion || $contribution instanceof OpinionVersion) {
            $trashMessageKey = 'the-proposal-has-been-successfully-moved-to-the-trash';
        } elseif ($contribution instanceof Argument || $contribution instanceof DebateArgument) {
            $trashMessageKey = 'the-argument-has-been-successfully-moved-to-the-trash';
        }

        return $this->translator->trans(id: $trashMessageKey);
    }
}
