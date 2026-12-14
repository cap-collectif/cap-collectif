<?php

namespace Capco\Tests\Validator;

use Capco\AppBundle\Validator\Constraints\MaxFolderSize;
use Capco\AppBundle\Validator\Constraints\MaxFolderSizeValidator;
use Capco\AppBundle\Validator\Constraints\MaxVocalFolderSize;
use Capco\AppBundle\Validator\Constraints\MaxVocalFolderSizeValidator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Violation\ConstraintViolationBuilderInterface;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Mocks the Finder and validator context graph instead of verifying project validation with
 * real files and violations.
 */
class MaxFolderSizeValidatorTest extends TestCase
{
    private ExecutionContextInterface $context;
    private MaxFolderSize $constraint;
    private Finder $finder;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->context = $this->createMock(ExecutionContextInterface::class);
        $this->finder = $this->createMock(Finder::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->constraint = new MaxFolderSize();
    }

    public function validateIgnoresNonUploadedFileValuesProvider(): \Generator
    {
        yield [null];

        yield ['string'];

        yield [[]];

        yield [123];

        yield [new \stdClass()];
    }

    public function testValidateWithUploadedFileAndFolderSizeUnderLimit(): void
    {
        $maxFolderSizeValidator = $this->init();

        $file1 = $this->createMock(SplFileInfo::class);
        $file1->method('getSize')->willReturn(300000); // 300KB

        $file2 = $this->createMock(SplFileInfo::class);
        $file2->method('getSize')->willReturn(200000); // 200KB

        $files = [$file1, $file2]; // Total: 500KB < 1MB

        $this->mockFinder(files: $files);

        $this->context->expects($this->never())->method('buildViolation');

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    public function testValidateWithUploadedFileAndFolderSizeOverLimit(): void
    {
        $maxFolderSizeValidator = $this->init();

        $file1 = $this->createMock(SplFileInfo::class);
        $file1->method('getSize')->willReturn(700000); // 700KB

        $file2 = $this->createMock(SplFileInfo::class);
        $file2->method('getSize')->willReturn(400000); // 400KB

        $files = [$file1, $file2]; // Total: 1.1MB > 1MB

        $this->mockFinder(files: $files);

        $violationBuilder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $violationBuilder->expects($this->once())
            ->method('addViolation')
        ;
        $this->logger->expects($this->once())
            ->method('error')
            ->with('The size of the folder 1.1 Mo exceeds the allowed limit of 976.6 Ko.')
        ;

        $this->context->expects($this->once())
            ->method('buildViolation')
            ->with($this->constraint->message)
            ->willReturn($violationBuilder)
        ;

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    public function testValidateWithEmptyFolder(): void
    {
        $maxFolderSizeValidator = $this->init();

        $files = [];

        $this->mockFinder(files: $files);

        $this->context->expects($this->never())->method('buildViolation');

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    public function testValidateVocalFolder(): void
    {
        $maxFolderSizeValidator = new MaxVocalFolderSizeValidator(maxSize: 1000000, projectDir: '/tmp/test', finder: $this->finder, logger: $this->logger);
        $maxFolderSizeValidator->initialize(context: $this->context);
        $constraint = new MaxVocalFolderSize();

        $this->mockFinder(files: [], folder: MaxVocalFolderSize::FOLDER);

        $this->context->expects($this->never())->method('buildViolation');

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $constraint);
    }

    public function testValidateWithLargeFiles(): void
    {
        $maxFolderSizeValidator = $this->init();

        $file1 = $this->createMock(SplFileInfo::class);
        $file1->method('getSize')->willReturn(2000000); // 2MB

        $files = [$file1]; // Total: 2MB > 1MB

        $this->mockFinder(files: $files);

        $violationBuilder = $this->createMock(ConstraintViolationBuilderInterface::class);
        $violationBuilder->expects($this->once())
            ->method('addViolation')
        ;
        $this->logger->expects($this->once())
            ->method('error')
            ->with('The size of the folder 1.9 Mo exceeds the allowed limit of 976.6 Ko.')
        ;

        $this->context->expects($this->once())
            ->method('buildViolation')
            ->with($this->constraint->message)
            ->willReturn($violationBuilder)
        ;

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    public function testValidateWithMultipleSmallFiles(): void
    {
        $maxFolderSizeValidator = $this->init();

        $files = [];

        for ($i = 0; $i < 10; ++$i) {
            $file = $this->createMock(SplFileInfo::class);
            $file->method('getSize')->willReturn(50000); // 50KB chacun
            $files[] = $file;
        }
        // Total: 500KB < 1MB

        $this->mockFinder(files: $files);

        $this->context->expects($this->never())->method('buildViolation');

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    public function testValidateWithZeroSizeFiles(): void
    {
        $maxFolderSizeValidator = $this->init();

        $file1 = $this->createMock(SplFileInfo::class);
        $file1->method('getSize')->willReturn(0);

        $file2 = $this->createMock(SplFileInfo::class);
        $file2->method('getSize')->willReturn(0);

        $files = [$file1, $file2]; // Total: 0 bytes

        $this->mockFinder(files: $files);

        $this->context->expects($this->never())->method('buildViolation');

        $maxFolderSizeValidator->validate(value: $this->getUploadedFile(), constraint: $this->constraint);
    }

    /**
     * @param SplFileInfo[] $files
     */
    private function mockFinder(array $files, string $folder = 'public/media/default/0001/01'): void
    {
        $this->finder->expects($this->once())
            ->method('files')
            ->willReturnSelf()
        ;

        $this->finder->expects($this->once())
            ->method('depth')
            ->with('== 0')
            ->willReturnSelf()
        ;

        $this->finder->expects($this->once())
            ->method('in')
            ->with('/tmp/test/' . trim(string: $folder, characters: '/') . '/')
            ->willReturnSelf()
        ;

        $this->finder->expects($this->once())
            ->method('getIterator')
            ->willReturn(new \ArrayIterator(array: $files))
        ;
    }

    private function init(): MaxFolderSizeValidator
    {
        $validator = new MaxFolderSizeValidator(maxSize: 1000000, projectDir: '/tmp/test', finder: $this->finder, logger: $this->logger);
        $validator->initialize(context: $this->context);

        return $validator;
    }

    private function getUploadedFile(): UploadedFile
    {
        return new UploadedFile(
            path: __FILE__,
            originalName: 'test.txt',
            mimeType: 'text/plain',
            error: null,
            test: true
        );
    }
}
