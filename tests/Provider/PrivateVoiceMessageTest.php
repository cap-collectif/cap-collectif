<?php

namespace Capco\Tests\Provider;

use Capco\AppBundle\Entity\Media;
use Capco\AppBundle\Provider\MediaProvider;
use Gaufrette\Adapter\Local;
use Gaufrette\Filesystem;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem as LocalFilesystem;
use Symfony\Component\HttpFoundation\File\File;

/**
 * @internal
 *
 * @coversNothing
 */
class PrivateVoiceMessageTest extends TestCase
{
    public function testVoiceIsStoredOutsidePublicMediaAndCannotUsePublicReader(): void
    {
        $root = sys_get_temp_dir() . '/private-voice-' . bin2hex(string: random_bytes(length: 8));
        $files = new LocalFilesystem();
        $files->mkdir(dirs: $root . '/public/media');
        $files->dumpFile(filename: $root . '/upload', content: 'private recording');

        try {
            $provider = new MediaProvider(filesystem: new Filesystem(adapter: new Local(directory: $root . '/public/media')), cacheManager: $this->createStub(CacheManager::class), projectDir: $root);
            $media = (new Media())->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT)->setProviderReference(providerReference: 'test.webm')->setBinaryContent(binaryContent: new File(path: $root . '/upload'));
            $provider->writeBinaryContentInFile(media: $media);
            self::assertSame('private recording', file_get_contents(filename: $root . '/var/vocal-contributions/test.webm'));
            self::assertFileDoesNotExist($root . '/public/media/' . Media::VOCAL_CONTRIBUTION_CONTEXT . '/0001/01/test.webm');
            self::assertNull($media->getBinaryContent());

            $publicMedia = (new Media())->setContext(context: 'default')->setProviderReference(providerReference: 'test.txt')->setBinaryContent(binaryContent: new File(path: $root . '/upload'));
            $provider->writeBinaryContentInFile(media: $publicMedia);
            self::assertSame('private recording', $provider->getOrGenerateReferenceFile(media: $publicMedia)->getContent());

            $this->expectException(\LogicException::class);
            $provider->getOrGenerateReferenceFile(media: $media);
        } finally {
            $files->remove(files: $root);
        }
    }

    public function testFailedVoiceCopyRemovesThePrivateFile(): void
    {
        $root = sys_get_temp_dir() . '/private-voice-' . bin2hex(string: random_bytes(length: 8));
        $files = new LocalFilesystem();
        $files->mkdir(dirs: $root . '/public/media');
        $files->mkdir(dirs: $root . '/var/vocal-contributions');
        $files->dumpFile(filename: $root . '/upload', content: 'private recording');
        $source = new File(path: $root . '/upload');
        $files->remove(files: $root . '/upload');
        $files->dumpFile(filename: $root . '/var/vocal-contributions/test.webm', content: 'partial recording');

        try {
            $provider = new MediaProvider(filesystem: new Filesystem(adapter: new Local(directory: $root . '/public/media')), cacheManager: $this->createStub(CacheManager::class), projectDir: $root);
            $media = (new Media())
                ->setContext(context: Media::VOCAL_CONTRIBUTION_CONTEXT)
                ->setProviderReference(providerReference: 'test.webm')
                ->setBinaryContent(binaryContent: $source)
            ;

            $copyFailed = false;

            try {
                $provider->writeBinaryContentInFile(media: $media);
            } catch (\Throwable) {
                $copyFailed = true;
            }

            self::assertTrue($copyFailed);
            self::assertFileDoesNotExist($root . '/var/vocal-contributions/test.webm');
        } finally {
            $files->remove(files: $root);
        }
    }
}
