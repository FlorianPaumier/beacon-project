<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Panel;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\Kernel;
use Twig\Environment;

final class ThemeConfigurationTest extends TestCase
{
    /** @throws \Throwable */
    public function testOnlyTheDefaultThemeBundleIsLinked(): void
    {
        $html = $this->render([]);

        static::assertMatchesRegularExpression('~dist/styles/themes/light-[^"]+\.css~', $html);
        static::assertSame(1, substr_count($html, needle: '<link rel="stylesheet"'));
        static::assertStringContainsString('default:light', $html);
    }

    /** @throws \Throwable */
    public function testUserThemesAreAddedAndOverrideBuiltInOnes(): void
    {
        $html = $this->render([
            'theme' => [
                'default' => 'deep-sea',
                'stylesheets' => [
                    'deep-sea' => 'https://example.test/sea.css',
                    'dark' => 'https://example.test/night.css',
                ],
            ],
        ]);

        static::assertSame(1, substr_count($html, needle: '<link rel="stylesheet"'));
        static::assertStringContainsString('default:deep-sea', $html);
        static::assertStringContainsString('https://example.test/sea.css', $html);
        static::assertStringNotContainsString('https://example.test/night.css', $html);
        static::assertStringNotContainsString('styles/themes/', $html);

        $override = $this->render([
            'theme' => [
                'stylesheets' => ['dark' => 'https://example.test/night.css'],
            ],
        ], 'dark');
        static::assertStringContainsString('https://example.test/night.css', $override);
        static::assertStringNotContainsString('styles/themes/', $override);
    }

    /** @throws \Throwable */
    public function testConfiguredBuiltInThemeReplacesLight(): void
    {
        $html = $this->render(['theme' => ['default' => 'monokai']]);
        static::assertMatchesRegularExpression('~dist/styles/themes/monokai-[^"]+\.css~', $html);
        static::assertSame(1, substr_count($html, needle: 'styles/themes/'));
    }

    /** @throws \Throwable */
    public function testUnknownDefaultThemeIsRefused(): void
    {
        static::assertStringContainsString('Unknown default theme', $this->failure(['theme' => [
            'default' => 'missing',
        ]]));
    }

    /** @throws \Throwable */
    public function testThemeNameMustBeSafeForAnAttributeSelector(): void
    {
        $config = ['theme' => ['stylesheets' => ['Bad "name' => 'x.css']]];

        static::assertStringContainsString('Invalid theme name', $this->failure($config));
    }

    /** @throws \Throwable */
    public function testListOfStylesheetsIsRefusedWithAClearMessage(): void
    {
        $config = ['theme' => ['stylesheets' => ['styles/a.css']]];

        static::assertStringContainsString('Invalid theme name', $this->failure($config));
    }

    /**
     * @param array<string, mixed> $config
     *
     * @throws \Throwable
     */
    private function failure(array $config): string
    {
        try {
            $this->render($config);
        } catch (\InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        static::fail('The configuration was accepted.');
    }

    /**
     * @param array<string, mixed> $config
     *
     * @throws \Throwable
     */
    private function render(array $config, ?string $theme = null): string
    {
        $kernel = new class('test', false, $config) extends Kernel {
            /** @param array<string, mixed> $config */
            public function __construct(
                string $environment,
                bool $debug,
                private readonly array $config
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
                        $container->loadFromExtension('framework', ['test' => true]);
                        $container->loadFromExtension('beacon_admin', $this->config);
                    }
                );
            }

            #[\Override]
            public function getProjectDir(): string
            {
                return sys_get_temp_dir().'/beacon-admin-theme-'.md5(serialize($this->config));
            }
        };
        $filesystem = new Filesystem();
        $filesystem->remove($kernel->getProjectDir());
        $filesystem->mkdir($kernel->getProjectDir().'/assets');

        try {
            $kernel->boot();
            /** @var ContainerInterface $services */
            $services = $kernel->getContainer()->get('test.service_container');
            /** @var Environment $twig */
            $twig = $services->get('twig');

            return
                $twig->createTemplate('default:{{ beacon_theme.default }}')->render()
                .$twig->render('@BeaconAdmin/theme/stylesheets.html.twig', ['bk_theme_name' => $theme])
            ;
        } finally {
            $kernel->shutdown();
            $filesystem->remove($kernel->getProjectDir());
        }
    }
}
