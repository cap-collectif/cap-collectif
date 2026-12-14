<?php

namespace Capco\AppBundle\Validator\Constraints;

use Capco\AppBundle\Manager\MediaManager;
use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use TusPhp\File;

class MaxFolderSizeValidator extends ConstraintValidator
{
    public function __construct(
        private readonly int $maxSize,
        private readonly string $projectDir,
        private readonly Finder $finder,
        private readonly LoggerInterface $logger
    ) {}

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof MaxFolderSize) {
            throw new UnexpectedTypeException(value: $constraint, expectedType: MaxFolderSize::class);
        }

        $this->validateFolderSize(value: $value, constraint: $constraint, folder: 'public/media/default/0001/01');
    }

    protected function validateFolderSize(mixed $value, Constraint $constraint, string $folder): void
    {
        if (
            !$value instanceof UploadedFile
            && !$value instanceof File
        ) {
            throw new \InvalidArgumentException(message: sprintf('The value must be an instance of "%s" or "%s"', UploadedFile::class, File::class));
        }

        $uploadedFileSize = $value instanceof UploadedFile ? $value->getSize() : $value->getFileSize();
        $totalSize = $this->getFolderSize(folder: $folder) + $uploadedFileSize;

        if ($totalSize > $this->maxSize) {
            $this->context->buildViolation(message: $constraint->message)
                ->addViolation()
            ;

            $this->logFolderSize(totalSize: $totalSize);
        }
    }

    protected function getFolderSize(string $folder): int
    {
        $this->finder->files()->depth(levels: '== 0')->in(dirs: sprintf('%s/%s/', $this->projectDir, trim(string: $folder, characters: '/')));

        $totalSize = 0;

        foreach ($this->finder as $file) {
            $fileSize = $file->getSize();

            if (false === $fileSize) {
                continue;
            }

            $totalSize += $fileSize;
        }

        return $totalSize;
    }

    protected function logFolderSize(int $totalSize): void
    {
        $this->logger->error(message: sprintf('The size of the folder %s exceeds the allowed limit of %s.', MediaManager::formatBytes(bytes: $totalSize), MediaManager::formatBytes(bytes: $this->maxSize)));
    }
}
