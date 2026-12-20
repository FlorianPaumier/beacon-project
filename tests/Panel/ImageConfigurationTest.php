<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Kernel;
use Twig\Environment;

final class ImageConfigurationTest extends TestCase
{
    private const array FILES = [
        'logo' => 'logo.png',
        'logo_dark' => 'logo-dark.png',
        'favicon' => 'favicon.png',
        'avatar' => 'avatar.webp',
        'placeholder' => 'placeholder.webp',
        'empty_default' => 'empty/default.webp',
        'empty_search' => 'empty/search.webp',
        'empty_notifications' => 'empty/notifications.webp',
        'empty_chart' => 'empty/chart.webp',
        'error_403' => 'error/403.webp',
        'error_404' => 'error/404.webp',
        'error_500' => 'error/500.webp',
        'login_light' => 'login-light.webp',
        'login_dark' => 'login-dark.webp',
        'maintenance' => 'maintenance.webp',
    ];

    /** @throws \Throwable */
    public function testDefaultImagesResolveThroughTheAssetMapper(): void
    {
        $urls = $this->urls([]);

        static::assertSame(array_keys(self::FILES), array_keys($urls));

        // A path the AssetMapper does not know comes back without a hash, and without an error.
        foreach (self::FILES as $key => $file) {
            $pattern =
                '~beacon-admin/images/'.preg_replace('~\.(\w+)$~', replacement: '-[^/]+\.$1', subject: $file).'$~';

            static::assertMatchesRegularExpression($pattern, $urls[$key] ?? '', $key);
        }
    }

    /** @throws \Throwable */
    public function testEveryDefaultImageExistsAndStaysSmall(): void
    {
        foreach (self::FILES as $file) {
            $path = __DIR__.'/../../assets/images/'.$file;

            static::assertFileExists($path);
            static::assertLessThan(150_000, filesize($path), $file);
        }
    }

    /** @throws \Throwable */
    public function testOneImageCanBeReplacedAndTheOthersKeepTheirDefault(): void
    {
        $urls = $this->urls(['images' => ['logo' => 'https://example.test/l.png']]);

        static::assertSame('https://example.test/l.png', $urls['logo'] ?? '');
        static::assertStringContainsString('beacon-admin/images/favicon-', $urls['favicon'] ?? '');
    }

    /** @throws \Throwable */
    public function testUnknownImageKeyIsRefused(): void
    {
        try {
            $this->urls(['images' => ['logoo' => 'x.png']]);
        } catch (InvalidConfigurationException $exception) {
            static::assertStringContainsString('logoo', $exception->getMessage());

            return;
        }

        static::fail('The configuration was accepted.');
    }

    /** @throws \Throwable */
    public function testEmptyImagePathIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->urls(['images' => ['logo' => '']]);
    }

    /** @throws \Throwable */
    public function testMirroredFileReplacesTheDefault(): void
    {
        $urls = $this->urls([], ['error/404.webp']);

        static::assertMatchesRegularExpression('~/beacon/images/error/404-[^/]+\.webp$~', $urls['error_404'] ?? '');
        static::assertStringContainsString('beacon-admin/images/error/500-', $urls['error_500'] ?? '');
    }

    /** @throws \Throwable */
    public function testConfigurationWinsOverTheMirroredFile(): void
    {
        $urls = $this->urls(['images' => ['logo' => 'https://example.test/l.png']], ['logo.png']);

        static::assertSame('https://example.test/l.png', $urls['logo'] ?? '');
    }

    /** @throws \Throwable */
    public function testMirroredFileWithAnotherExtensionIsIgnored(): void
    {
        $urls = $this->urls([], ['logo.svg']);

        static::assertStringContainsString('beacon-admin/images/logo-', $urls['logo'] ?? '');
    }

    /** @throws \Throwable */
    public function testNonStringImagePathIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->urls(['images' => ['logo' => true]]);
    }

    /**
     * @param array<string, mixed> $config
     * @param list<string>         $mirrored files created under the application's assets/beacon/images/
     *
     * @return array<array-key, string> image key to public URL
     *
     * @throws \Throwable
     */
    private function urls(array $config, array $mirrored = []): array
    {
        $directory = sys_get_temp_dir().'/beacon-admin-image-'.md5(serialize([$config, $mirrored]));
        $kernel = new class('test', false, $config, $directory) extends Kernel {
            /** @param array<string, mixed> $config */
            public function __construct(
                string $environment,
                bool $debug,
                private readonly array $config,
                private readonly string $directory
            ) {
                parent::__construct($environment, $debug);
            }

            #[\Override]
            public function registerBundles(): iterable
            {
                return [new FrameworkBundle(), new TwigBundle(), new BeaconAdminBundle()];
            }

            /** @throws \Exception */
            #[\Override]
            public function registerContainerConfiguration(LoaderInterface $loader): void
            {
                $loader->load(
                    /** @throws \Throwable */
                    function (ContainerBuilder $container): void {
                        $container->loadFromExtension('framework', [
                            'test' => true,
                            'asset_mapper' => ['paths' => ['assets/']],
                        ]);
                        $container->loadFromExtension('beacon_admin', $this->config);
                    }
                );
            }

            #[\Override]
            public function getProjectDir(): string
            {
                return $this->directory;
            }
        };
        $filesystem = new Filesystem();
        $filesystem->remove($directory);
        $filesystem->mkdir($directory.'/assets');

        foreach ($mirrored as $file) {
            $filesystem->dumpFile($directory.'/assets/beacon/images/'.$file, 'host');
        }

        try {
            $kernel->boot();
            /** @var ContainerInterface $services */
            $services = $kernel->getContainer()->get('test.service_container');
            /** @var Environment $twig */
            $twig = $services->get('twig');
            $lines = $twig->createTemplate(
                '{% for key, path in beacon_images %}{{ key }} {{ asset(path)|raw }}{{ "\\n" }}{% endfor %}'
            )->render();
            $urls = [];

            foreach (explode("\n", trim($lines)) as $line) {
                $parts = explode(' ', $line, limit: 2);
                $urls[$parts[0]] = $parts[1] ?? '';
            }

            return $urls;
        } finally {
            $kernel->shutdown();
            $filesystem->remove($directory);
        }
    }
}
