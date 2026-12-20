<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin;

use Closure;
use Devgeek\BeaconAdmin\Shared\Domain\ColorRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\IconRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\SharedIconAlias;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

// @mago-expect lint:cyclomatic-complexity,kan-defect
class BeaconAdminBundle extends AbstractBundle
{
    private const array THEMES = [
        'light' => '@devgeek/beacon-admin/dist/styles/themes/light.css',
        'dark' => '@devgeek/beacon-admin/dist/styles/themes/dark.css',
        'monokai' => '@devgeek/beacon-admin/dist/styles/themes/monokai.css',
    ];

    /** Image key to file name under "images/". */
    private const array IMAGES = [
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

    /** @throws \InvalidArgumentException */
    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $root = $definition->rootNode()->children();

        $images = $root->arrayNode('images')
            ->info(
                'Image key to asset path or URL. Unset keys use assets/beacon/images/ in the application when the file is there, else the bundled image.'
            )
            ->addDefaultsIfNotSet()
            ->children();

        foreach (array_keys(self::IMAGES) as $key) {
            $images->stringNode($key)->cannotBeEmpty()->end();
        }

        $root->arrayNode('toasts')
            ->addDefaultsIfNotSet()
            ->children()
            ->integerNode('max')
            ->info('Number of toasts visible at once. The oldest one is dropped first.')
            ->defaultValue(3)
            ->min(1)
            ->end()
            ->end()
            ->end();

        $root->arrayNode('icons')
            ->info('Icon alias key to icon name, such as shared.modal.close: "lucide:x". Names are "set:name".')
            ->useAttributeAsKey('alias')
            ->normalizeKeys(false)
            ->scalarPrototype()
            ->cannotBeEmpty()
            ->end()
            ->end();

        $root->arrayNode('colors')
            ->info(
                'Color name to one color (hex, rgb() or oklch()) that a palette is generated from, or to all eleven shades
                (50 to 950). Added to the built-in primary, gray, info, success, warning and danger.'
            )
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->variablePrototype()
            ->end()
            ->end();

        $root->arrayNode('closure_services')
            ->info('Service ids, usually types, that closures may receive by parameter type. Nothing else is injected.')
            ->scalarPrototype()
            ->cannotBeEmpty()
            ->end()
            ->end();

        $root->arrayNode('theme')
            ->addDefaultsIfNotSet()
            ->children()
            ->scalarNode('default')
            ->info('Name of the default theme. A fixed value: %env()% is not supported.')
            ->defaultValue('light')
            ->cannotBeEmpty()
            ->end()
            ->arrayNode('stylesheets')
            ->info(
                'Theme name to asset path. Added to the built-in light, dark and monokai themes; same name replaces.'
            )
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->scalarPrototype()
            ->cannotBeEmpty()
            ->end()
            ->end()
            ->end()
            ->end()
            ->end();
    }

    /** @throws ParameterNotFoundException */
    #[\Override]
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'asset_mapper' => ['paths' => [\dirname(__DIR__).'/assets' => '@devgeek/beacon-admin']],
        ]);
        $container->prependExtensionConfig('twig_component', [
            'defaults' => [__NAMESPACE__.'\\Shared\\UI\\' => '@BeaconAdmin/components/'],
        ]);

        // Icons are drawn by symfony/ux-icons when the application has it.
        $bundles = $container->getParameter('kernel.bundles');

        if (\is_array($bundles) && null !== ($bundles['UXIconsBundle'] ?? null)) {
            $container->prependExtensionConfig('ux_icons', [
                'icon_sets' => ['heroicons' => ['path' => \dirname(__DIR__).'/assets/icons/heroicons']],
            ]);
        }
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @throws \InvalidArgumentException
     * @throws ParameterNotFoundException
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        /** @var array{
         *     theme: array{
         *      default: string,
         *      stylesheets?: array<array-key, string>
         *     },
         *     images: array<string, string>,
         *     toasts: array{max: int},
         *     icons?: array<string, string>,
         *     colors?: array<string, string|array<array-key, string>>,
         *     closure_services?: list<string>
         *    } $config */
        $default = $config['theme']['default'];
        $stylesheets = array_replace(self::THEMES, $config['theme']['stylesheets'] ?? []);

        // Names end up in a CSS attribute selector.
        foreach (array_keys($stylesheets) as $name) {
            if (1 !== preg_match('/^[a-z][a-z0-9_-]*\z/', (string) $name)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Invalid theme name "%s": use lowercase letters, digits, "-" or "_".',
                    $name
                ));
            }
        }

        if (!\array_key_exists($default, $stylesheets)) {
            throw new \InvalidArgumentException(\sprintf(
                'Unknown default theme "%s": add it under "beacon_admin.theme.stylesheets".',
                $default
            ));
        }

        if (class_exists(Command::class)) {
            foreach ([Panel\UI\InstallCommand::class, Panel\UI\DoctorCommand::class] as $command) {
                $configurator->services()->set($command)->args(['%kernel.project_dir%'])->tag('console.command');
            }
            foreach (['beacon:panels' => false, 'beacon:resources' => true] as $commandName => $resources) {
                $configurator->services()
                    ->set($commandName, Resource\UI\InspectCommand::class)
                    ->args([
                        new Reference(
                            Panel\UI\Panels::class,
                            ContainerInterface::NULL_ON_INVALID_REFERENCE
                        ),
                        $resources,
                    ])
                    ->tag('console.command', ['command' => $commandName]);
            }
        }

        $bundles = $container->hasParameter('kernel.bundles') ? $container->getParameter('kernel.bundles') : [];
        if (\is_array($bundles) && \array_key_exists('MakerBundle', $bundles)) {
            $this->applyConfiguration($configurator, $bundles);
        }

        $icons = $config['icons'] ?? [];
        $colors = $config['colors'] ?? [];

        // Built here too, so a bad name or color fails when the container is compiled.
        new IconRegistry(SharedIconAlias::cases(), $icons);
        ColorRegistry::create($colors);

        $closureServices = $config['closure_services'] ?? [];

        foreach ($closureServices as $id) {
            if (!class_exists($id) && !interface_exists($id)) {
                throw new \InvalidArgumentException(\sprintf(
                    'Invalid "beacon_admin.closure_services" entry "%s": it must be an existing class or interface name.',
                    $id
                ));
            }
        }

        $settings = [
            'theme_default' => $default,
            'theme_stylesheets' => $stylesheets,
            'images' => $this->images($config['images'], $container),
            'icons' => $icons,
            'colors' => $colors,
            'closure_services' => $closureServices,
            'toasts_max' => $config['toasts']['max'],
        ];

        // One file per context in config/services/, each returning a closure that registers that context's services.
        foreach (['shared', 'panel', 'schema', 'notification', 'action', 'form', 'infolist'] as $context) {
            // @mago-expect analysis:mixed-assignment
            $wire = require \dirname(__DIR__).'/config/services/'.$context.'.php';
            \assert($wire instanceof \Closure, description: 'A services file returns a closure');
            $wire($configurator, $container, $settings);
        }
    }

    /**
     * @param array<array-key, mixed> $bundles
     */
    private function applyConfiguration(ContainerConfigurator $configurator, array $bundles = []): void
    {
        foreach ([
            Resource\UI\MakeResource::class,
            Resource\UI\MakePanel::class,
            Resource\UI\MakePage::class,
        ] as $maker) {
            $configurator->services()->set($maker)->tag('maker.command');
        }
        if (
            \array_key_exists('DoctrineBundle', $bundles)
            && interface_exists(EntityManagerInterface::class)
        ) {
            $configurator->services()
                ->set(Resource\Infrastructure\DoctrineResourceMetadata::class)
                ->args([new Reference('doctrine.orm.entity_manager')]);
            $configurator->services()
                ->get(Resource\UI\MakeResource::class)
                ->args([
                    new Reference(
                        Resource\Infrastructure\DoctrineResourceMetadata::class
                    ),
                ]);
        }
    }

    /**
     * @param array<string, string> $configured
     *
     * @return array<string, string> image key to asset path or URL
     *
     * @throws ParameterNotFoundException
     */
    private function images(array $configured, ContainerBuilder $container): array
    {
        $project = $container->getParameter('kernel.project_dir');
        \assert(\is_string($project), description: 'kernel.project_dir is a string');
        $images = [];

        foreach (self::IMAGES as $key => $file) {
            $mirrored = $project.'/assets/beacon/images/'.$file;
            // Only presence is watched: the debug container rebuilds when the file appears or disappears.
            // ContainerBuilder::fileExists() without content tracking would miss a removal.
            $container->addResource(new FileExistenceResource($mirrored));
            $images[$key] =
                $configured[$key]
                ?? (
                    is_file($mirrored)
                        ? 'beacon/images/'.$file
                        : '@devgeek/beacon-admin/images/'.$file
                );
        }

        return $images;
    }
}
