<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Same file as the former Sonata export (/admin/capco/app/opinion/export?format=csv): the mapped fields of the
 * entity, formatted by sonata-project/exporter, for the opinions of the back-office list.
 */
class OpinionAdminExportController extends AbstractController
{
    // Order of the Doctrine mapping, as returned by the Sonata ModelManager::getExportFields()
    private const FIELDS = [
        'updatedAt',
        'position',
        'ranking',
        'bodyUsingJoditWysiwyg',
        'moderationToken',
        'pinned',
        'published',
        'publishedAt',
        'slug',
        'title',
        'body',
        'createdAt',
        'trashedStatus',
        'trashedAt',
        'trashedReason',
        'id',
    ];
    private const CSV_DELIMITER = ';';
    private const BATCH_SIZE = 500;

    public function __construct(
        private readonly OpinionRepository $opinionRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @Route("/export-opinions", name="app_export_opinions", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    public function exportAction(Request $request): Response
    {
        $viewer = $this->getUser();
        if (!$viewer instanceof User) {
            throw $this->createAccessDeniedException();
        }
        // Like Sonata, the file follows the filter of the list.
        $search = $request->query->get(key: 'search');
        $search = \is_string(value: $search) && '' !== trim(string: $search) ? $search : null;

        $this->actionLogger->logExport(user: $viewer, description: 'des propositions');

        $response = new StreamedResponse(callback: function () use ($viewer, $search): void {
            $output = fopen(filename: 'php://output', mode: 'w');
            if (false === $output) {
                throw new \RuntimeException(message: 'Could not open the CSV output stream.');
            }

            // Sonata translated each field name as a label: only "title" has a translation.
            $transform = fn (string $field) => $this->translator->trans(id: $field, parameters: [], domain: 'CapcoAppBundle');

            $mappedValues = [];

            foreach (self::FIELDS as $key => $field2) {
                $mappedValues[$key] = $transform(field: $field2);
            }

            fputcsv(
                stream: $output,
                fields: $mappedValues,
                separator: self::CSV_DELIMITER
            );

            $propertyAccessor = PropertyAccess::createPropertyAccessor();
            $count = 0;
            foreach ($this->opinionRepository->iterateAdmin(viewer: $viewer, search: $search) as $opinion) {
                $transform = fn (string $field) => self::formatValue(value: $propertyAccessor->getValue(objectOrArray: $opinion, propertyPath: $field));

                $mappedValues2 = [];

                foreach (self::FIELDS as $key => $field2) {
                    $mappedValues2[$key] = $transform(field: $field2);
                }

                fputcsv(
                    stream: $output,
                    fields: $mappedValues2,
                    separator: self::CSV_DELIMITER
                );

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
                filename: sprintf('export_opinion_%s.csv', (new \DateTime())->format(format: 'Y_m_d_H_i_s'))
            )
        );

        return $response;
    }

    /**
     * Same formatting as Sonata\Exporter\Source\AbstractPropertySourceIterator::getValue() for these fields.
     */
    private static function formatValue(mixed $value): bool|float|int|string|null
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(format: 'r');
        }

        return \is_scalar(value: $value) || null === $value ? $value : null;
    }
}
