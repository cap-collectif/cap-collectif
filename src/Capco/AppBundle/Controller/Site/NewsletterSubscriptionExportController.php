<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\NewsletterSubscriptionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

class NewsletterSubscriptionExportController extends AbstractController
{
    private const CSV_DELIMITER = ';';
    private const BATCH_SIZE = 500;

    public function __construct(
        private readonly NewsletterSubscriptionRepository $newsletterSubscriptionRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @Route("/export-newsletter-subscriptions", name="app_export_newsletter_subscriptions", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    public function exportAction(): Response
    {
        $this->actionLogger->logExport(user: $this->getUser(), description: 'des inscrits à la lettre d\'information');

        $response = new StreamedResponse(callback: function (): void {
            $output = fopen(filename: 'php://output', mode: 'w');
            if (false === $output) {
                throw new \RuntimeException(message: 'Could not open the CSV output stream.');
            }

            // UTF-8 BOM so that spreadsheet software detects the encoding
            fwrite(stream: $output, data: "\xEF\xBB\xBF");
            fputcsv(stream: $output, fields: [
                $this->translator->trans(id: 'admin.fields.newsletter_subscription.email', parameters: [], domain: 'CapcoAppBundle'),
                $this->translator->trans(id: 'admin.fields.newsletter_subscription.is_enabled', parameters: [], domain: 'CapcoAppBundle'),
                $this->translator->trans(id: 'admin.fields.newsletter_subscription.created_at', parameters: [], domain: 'CapcoAppBundle'),
            ], separator: self::CSV_DELIMITER);

            $yes = $this->translator->trans(id: 'global.yes', parameters: [], domain: 'CapcoAppBundle');
            $no = $this->translator->trans(id: 'global.no', parameters: [], domain: 'CapcoAppBundle');
            $count = 0;
            foreach ($this->newsletterSubscriptionRepository->iterateAllOrderedByEmail() as $subscription) {
                fputcsv(stream: $output, fields: [
                    $subscription->getEmail(),
                    $subscription->getIsEnabled() ? $yes : $no,
                    $subscription->getCreatedAt()->format(format: 'Y-m-d H:i:s'),
                ], separator: self::CSV_DELIMITER);

                // Keep memory usage flat on large lists
                if (0 === ++$count % self::BATCH_SIZE) {
                    $this->entityManager->clear();
                }
            }

            fclose(stream: $output);
        });

        $response->headers->set(key: 'Content-Type', values: 'text/csv; charset=UTF-8');
        $response->headers->set(
            key: 'Content-Disposition',
            values: HeaderUtils::makeDisposition(
                disposition: HeaderUtils::DISPOSITION_ATTACHMENT,
                filename: sprintf('newsletter_subscriptions_%s.csv', (new \DateTime())->format(format: 'Y-m-d'))
            )
        );

        return $response;
    }
}
