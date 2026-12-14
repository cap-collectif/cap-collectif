<?php

namespace Capco\AppBundle\Command\Service\FilePathResolver;

use Capco\AppBundle\Entity\Steps\AbstractStep;
use Capco\AppBundle\Enum\ExportVariantsEnum;

class ContributionsFilePathResolver extends AbstractFilePathResolver
{
    public function getSimplifiedExportPath(AbstractStep $step): string
    {
        return sprintf('%s%s/%s', $this->exportDirectory, $step->getType(), $this->getFileName(step: $step, variant: ExportVariantsEnum::SIMPLIFIED));
    }

    public function getFullExportPath(AbstractStep $step): string
    {
        return sprintf('%s%s/%s', $this->exportDirectory, $step->getType(), $this->getFileName(step: $step, variant: ExportVariantsEnum::FULL));
    }

    public function getRestrictedFullExportPath(AbstractStep $step): string
    {
        return substr(string: $this->getFullExportPath(step: $step), offset: 0, length: -4) . '_without_pending.csv';
    }

    public function getGroupedExportPath(AbstractStep $step): string
    {
        return sprintf('%s%s/%s', $this->exportDirectory, $step->getType(), $this->getFileName(step: $step, variant: ExportVariantsEnum::GROUPED));
    }

    public function getFileName(AbstractStep $step, ExportVariantsEnum $variant): string
    {
        $fileName = sprintf(
            'contributions_%s_%s',
            $step->getProject()
                ? $step->getProject()->getSlug()
                : $step->getId(),
            $step->getSlug()
        );

        if (\strlen(string: $fileName) >= 230) {
            $fileName = md5(string: $fileName);
        }

        $fileNameSuffix = ExportVariantsEnum::getFileSuffix(variant: $variant);

        $fileName .= $fileNameSuffix;

        return $fileName . '.csv';
    }
}
