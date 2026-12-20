<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Devgeek\BeaconAdmin\BeaconAdminBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\Icons\UXIconsBundle;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/** A minimal host application with the UI kit installed. */
class TestKernel extends Kernel
{
    use MicroKernelTrait;

    #[\Override]
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new TwigBundle(),
            new TwigComponentBundle(),
            new StimulusBundle(),
            new LiveComponentBundle(),
            new UXIconsBundle(),
            new BeaconAdminBundle(),
        ];
    }

    #[\Override]
    public function getProjectDir(): string
    {
        return sys_get_temp_dir().'/beacon-admin-kit-'.(int) getmypid().'-'.hash('xxh128', static::class);
    }

    /** @throws \Symfony\Component\DependencyInjection\Exception\InvalidArgumentException */
    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => hash('xxh128', self::class),
            'test' => 'nontest' !== $this->environment,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'property_info' => ['enabled' => true],
            'translator' => ['fallbacks' => ['en']],
        ]);
        $container->extension('twig', ['default_path' => __DIR__.'/templates', 'strict_variables' => true]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);
        if ('onetoast' === $this->environment) {
            $container->extension('beacon_admin', ['toasts' => ['max' => 1]]);
        }

        $container->extension('beacon_admin', ['closure_services' => [
            \Symfony\Contracts\Translation\TranslatorInterface::class,
        ]]);
        $container->services()
            ->alias('test.evaluator', \Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator::class)
            ->public();

        $container->services()->set(NoteRenderer::class)->autoconfigure();
        $container->services()->set(ButtonLeafRenderer::class)->autowire()->autoconfigure();
        $container->services()->set(ChartRenderer::class)->autowire()->autoconfigure();

        $container->services()->set('logger', \Psr\Log\NullLogger::class);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/admin/_components');
    }
}
