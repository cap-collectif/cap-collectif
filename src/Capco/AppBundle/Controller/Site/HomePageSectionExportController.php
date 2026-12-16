<?php

namespace Capco\AppBundle\Controller\Site;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Resolver\SectionResolver;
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
 * CSV export of the sections of the back-office list: the mapped fields of the entity, without the translated ones
 * (title, subtitle, content). The file holds no personal data, so it is not recorded in the activity log.
 */
class HomePageSectionExportController extends AbstractController
{
    // Order of the Doctrine mapping
    private const FIELDS = [
        'type',
        'position',
        'nbObjects',
        'enabled',
        'metricsToDisplayBasics',
        'metricsToDisplayEvents',
        'metricsToDisplayProjects',
        'displayMode',
        'createdAt',
        'updatedAt',
        'associatedFeatures',
        'centerLatitude',
        'centerLongitude',
        'isLegendEnabledOnImage',
        'id',
        'zoomMap',
    ];
    private const CSV_DELIMITER = ';';

    public function __construct(
        private readonly SectionResolver $sectionResolver,
        private readonly TranslatorInterface $translator
    ) {}

    /**
     * @Route("/export-home-page-sections", name="app_export_home_page_sections", options={"i18n" = false})
     *
     * @Security("is_granted('ROLE_ADMIN')")
     */
    public function exportAction(Request $request): Response
    {
        // The file follows the search of the list.
        $search = $request->query->get(key: 'search');
        $search = \is_string(value: $search) ? trim(string: $search) : '';

        $response = new StreamedResponse(callback: function () use ($search): void {
            $output = fopen(filename: 'php://output', mode: 'w');
            if (false === $output) {
                throw new \RuntimeException(message: 'Could not open the CSV output stream.');
            }

            // Each field name is translated as a column label, when a translation exists.
            $headers = [];
            foreach (self::FIELDS as $field) {
                $headers[] = $this->translator->trans(id: $field, domain: 'CapcoAppBundle');
            }
            fputcsv(stream: $output, fields: $headers, separator: self::CSV_DELIMITER);

            $propertyAccessor = PropertyAccess::createPropertyAccessor();

            // Same sections and order as the list: enabled features only, by position
            /** @var Section $section */
            foreach ($this->sectionResolver->getDisplayableOrdered() as $section) {
                if ('' !== $search && false === mb_stripos(haystack: (string) $section->getTitle(), needle: $search)) {
                    continue;
                }

                $row = [];
                foreach (self::FIELDS as $field) {
                    $row[] = self::formatValue(value: $propertyAccessor->getValue(objectOrArray: $section, propertyPath: $field));
                }
                fputcsv(stream: $output, fields: $row, separator: self::CSV_DELIMITER);
            }

            fclose(stream: $output);
        });

        $response->headers->set(key: 'Content-Type', values: 'text/csv; charset=UTF-8');
        $response->headers->set(
            key: 'Content-Disposition',
            values: HeaderUtils::makeDisposition(
                disposition: HeaderUtils::DISPOSITION_ATTACHMENT,
                filename: sprintf('export_section_%s.csv', (new \DateTime())->format(format: 'Y_m_d_H_i_s'))
            )
        );

        return $response;
    }

    /**
     * Dates in RFC 2822 (`r`), arrays as "[a, b]", scalars as is (fputcsv writes true as 1 and false as an empty string).
     */
    private static function formatValue(mixed $value): bool|float|int|string|null
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format(format: 'r');
        }
        if (\is_array(value: $value)) {
            $items = [];
            foreach ($value as $item) {
                $items[] = (string) self::formatValue(value: $item);
            }

            return '[' . implode(separator: ', ', array: $items) . ']';
        }

        return \is_scalar(value: $value) || null === $value ? $value : null;
    }
}
