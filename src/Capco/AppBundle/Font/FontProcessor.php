<?php

namespace Capco\AppBundle\Font;

use FontLib\Font;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class FontProcessor
{
    private const EXCLUDED_FILE_PATTERNS = ['__MACOSX'];
    private const ALLOWED_EXTENSIONS = ['ttf', 'otf', 'eot', 'woff', 'woff2'];
    private const CSS_FORMAT_MAPPING = [
        'ttf' => 'truetype',
        'eot' => 'eot',
        'woff' => 'woff',
        'woff2' => 'woff2',
        'otf' => 'truetype',
    ];

    public function __construct(
        private readonly LoggerInterface $logger
    ) {}

    public function processArchive(UploadedFile $archive): array
    {
        $zip = new \ZipArchive();
        $tmp = sys_get_temp_dir();
        $fonts = [];
        if (true === $zip->open(filename: $archive->getRealPath())) {
            for ($i = 0; $i < $zip->numFiles; ++$i) {
                $filename = $zip->getNameIndex(index: $i);
                $fileinfo = pathinfo(path: $filename);
                if (
                    isset($fileinfo['extension'])
                    && \in_array(needle: $fileinfo['extension'], haystack: self::ALLOWED_EXTENSIONS, strict: true)
                    // Needs to filter out some temp files created by ZipArchive in macOS. See https://stackoverflow.com/questions/49985338/how-to-remove-macosx-while-using-ziparchive
                    && !preg_match(
                        pattern: '/(' . implode(separator: '|', array: self::EXCLUDED_FILE_PATTERNS) . ')/i',
                        subject: $filename
                    )
                ) {
                    $file = $tmp . \DIRECTORY_SEPARATOR . $fileinfo['basename'];
                    copy(from: "zip://{$archive->getRealPath()}#{$filename}", to: $file);
                    $fonts[] = $this->processFont(file: new UploadedFile(path: $file, originalName: $fileinfo['basename']));
                }
            }
            $zip->close();
        }

        return $fonts;
    }

    public function processFont(UploadedFile $file): array
    {
        $extension = $file->getClientOriginalExtension();
        if (!\in_array(needle: $extension, haystack: self::ALLOWED_EXTENSIONS, strict: true)) {
            throw new \InvalidArgumentException(message: sprintf('The file extension ("%s") must be one of the followings: %s', $file->getClientOriginalExtension(), implode(separator: ', ', array: self::ALLOWED_EXTENSIONS)));
        }
        $font = Font::load(file: $file->getRealPath());
        if (!$font) {
            return [
                'file' => $file,
                'extension' => $extension,
                'name' => explode(separator: '.', string: $file->getClientOriginalName())[0],
                'format' => $extension,
                'style' => null,
                'fullname' => null,
                'weight' => null,
            ];
        }
        $font->parse();
        $name = $font->getFontName();
        $fullname = $font->getFontSubfamilyID();
        $style = false !== stripos(haystack: (string) $font->getFontSubfamily(), needle: 'italic') ? 'italic' : 'normal';

        try {
            $process = new Process(command: ['fc-scan', '--format', '%{family} | %{fullname}', $file]);
            $process->mustRun();
            if (!empty($process->getOutput())) {
                [$family, $fullname] = explode(separator: ' | ', string: $process->getOutput());
                $familyParts = explode(separator: ',', string: $family);
                $name = \count(value: $familyParts) > 0 ? $familyParts[0] : $font->getFontName();
            }
        } catch (ProcessFailedException) {
            $this->logger->warning(
                message: sprintf(
                    "Unable to read font name from file '%s' using fc-scan",
                    $file->getFilename()
                )
            );
        } finally {
            return [
                'file' => $file,
                'extension' => $extension,
                'name' => $name,
                'format' => self::CSS_FORMAT_MAPPING[$extension] ?? 'truetype',
                'style' => $style,
                'fullname' => $fullname,
                'weight' => (int) $font->getFontWeight(),
            ];
        }
    }
}
