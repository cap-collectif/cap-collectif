<?php

namespace Capco\AppBundle\Command\Service\FilePathResolver;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;

class ParticipantsFilePathResolver extends AbstractFilePathResolver
{
    public function getSimplifiedExportPath(AbstractStep $step): string
    {
        return sprintf('%s%s/%s', $this->exportDirectory, $step->getType(), $this->getFileName(step: $step, variant: ExportVariantsEnum::SIMPLIFIED));
    }

    public function getFullExportPath(AbstractStep $step): string
    {
        return sprintf('%s%s/%s', $this->exportDirectory, $step->getType(), $this->getFileName(step: $step, variant: ExportVariantsEnum::FULL));
    }

    public function getGroupedExportPath(AbstractStep $step): string
    {
        return '';
    }

    public function getFileName(AbstractStep $step, ExportVariantsEnum $variant): string
    {
        $fileName = sprintf(
            'participants_%s_%s',
            $step->getProject()
                ? $step->getProject()->getSlug()
                : $step->getId(),
            $step->getSlug()
        );

        if (\strlen(string: $fileName) >= 230) {
            $fileName = md5(string: $fileName);
        }

        if (ExportVariantsEnum::SIMPLIFIED === $variant) {
            $fileName .= '_simplified';
        } elseif (ExportVariantsEnum::GROUPED === $variant) {
            $fileName .= '_grouped';
        }

        return $fileName . '.csv';
    }
}
