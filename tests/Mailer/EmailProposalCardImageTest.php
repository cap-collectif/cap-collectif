<?php

namespace Capco\Tests\Mailer;

use Imagine\Imagick\Imagine;
use Liip\ImagineBundle\Binary\SimpleMimeTypeGuesser;
use Liip\ImagineBundle\Imagine\Cache\CacheManager;
use Liip\ImagineBundle\Imagine\Cache\Resolver\WebPathResolver;
use Liip\ImagineBundle\Imagine\Cache\SignerInterface;
use Liip\ImagineBundle\Imagine\Filter\FilterConfiguration;
use Liip\ImagineBundle\Imagine\Filter\FilterManager;
use Liip\ImagineBundle\Imagine\Filter\Loader\ThumbnailFilterLoader;
use Liip\ImagineBundle\Model\FileBinary;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mime\MimeTypes;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the JPEG cache URL used by moderation emails without database fixtures.
 */
class EmailProposalCardImageTest extends TestCase
{
    public function testJpegCategoryImageIsCachedAndServedAsJpeg(): void
    {
        $filter = 'email_proposal_card';
        $config = Yaml::parseFile(filename: __DIR__ . '/../../config/packages/liip_imagine.yaml')['liip_imagine']['filter_sets'][$filter];
        $filters = new FilterConfiguration(filters: [$filter => $config]);
        $manager = new FilterManager(filterConfig: $filters, imagine: new Imagine(), mimeTypeGuesser: new SimpleMimeTypeGuesser(mimeTypeGuesser: new MimeTypes()));
        $manager->addLoader(filter: 'thumbnail', loader: new ThumbnailFilterLoader());
        $source = __DIR__ . '/../../public/map_placeholder.jpg';
        $binary = $manager->applyFilter(binary: new FileBinary(path: $source, mimeType: 'image/jpeg', format: 'jpg'), filter: $filter);
        self::assertSame('image/jpeg', $binary->getMimeType());
        $content = $binary->getContent();
        self::assertIsString($content);
        self::assertStringStartsWith("\xff\xd8\xff", $content);

        $directory = sys_get_temp_dir() . '/email-card-' . bin2hex(string: random_bytes(length: 8));
        $filesystem = new Filesystem();
        $context = new RequestContext(baseUrl: '', method: 'GET', host: 'example.test', scheme: 'https');
        $resolver = new WebPathResolver(filesystem: $filesystem, requestContext: $context, webRootDir: $directory);
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturn('https://example.test/media/cache/resolve/email_proposal_card/category/example.jpg');
        $cache = new CacheManager(filterConfig: $filters, router: $router, signer: $this->createStub(SignerInterface::class), dispatcher: new EventDispatcher());
        $cache->addResolver(filter: 'default', resolver: $resolver);
        $path = '/category/example.jpg';

        try {
            self::assertStringEndsWith('.jpg', $cache->getBrowserPath(path: $path, filter: $filter));
            $cache->store(binary: $binary, path: $path, filter: $filter);
            $url = $cache->getBrowserPath(path: $path, filter: $filter);
            self::assertStringEndsWith('/media/cache/email_proposal_card/category/example.jpg', $url);
            $file = $directory . parse_url(url: $url, component: \PHP_URL_PATH);
            self::assertFileExists($file);
            self::assertSame('image/jpeg', mime_content_type(filename: $file));
            $response = new BinaryFileResponse(file: $file);
            $response->prepare(request: Request::create(uri: $url));
            self::assertSame('image/jpeg', $response->headers->get(key: 'Content-Type'));
        } finally {
            $filesystem->remove(files: $directory);
        }
    }
}
