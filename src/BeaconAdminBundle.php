<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin;

use Devgeek\BeaconAdmin\Panel\UI\Twig\ThemeExtension;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class BeaconAdminBundle extends AbstractBundle
{
    private const array THEMES = [
        'light' => '@devgeek/beacon-admin/styles/themes/light.css',
        'dark' => '@devgeek/beacon-admin/styles/themes/dark.css',
        'monokai' => '@devgeek/beacon-admin/styles/themes/monokai.css',
    ];

    #[\Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition
            ->rootNode()
            ->children()
                ->arrayNode('theme')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('default')
                            ->info('Name of the default theme. A fixed value: %env()% is not supported.')
                            ->defaultValue('light')
                            ->cannotBeEmpty()
                        ->end()
                        ->arrayNode('stylesheets')
                            ->info('Theme name to asset path. Added to the built-in light, dark and monokai themes; same name replaces.')
                            ->useAttributeAsKey('name')
                            ->normalizeKeys(false)
                            ->scalarPrototype()->cannotBeEmpty()->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    #[\Override]
    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('framework', [
            'asset_mapper' => ['paths' => [\dirname(__DIR__).'/assets' => '@devgeek/beacon-admin']],
        ]);
    }

    /**
     * @param array<array-key, mixed> $config
     *
     * @throws \InvalidArgumentException
     */
    #[\Override]
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        /** @var array{theme: array{default: string, stylesheets?: array<array-key, string>}} $config */
        $default = $config['theme']['default'];
        $stylesheets = array_replace(self::THEMES, $config['theme']['stylesheets'] ?? []);

        // Names end up in a CSS attribute selector.
        foreach (array_keys($stylesheets) as $name) {
            if (1 !== preg_match('/^[a-z][a-z0-9_-]*\z/', (string) $name)) {
                throw new \InvalidArgumentException(\sprintf('Invalid theme name "%s": use lowercase letters, digits, "-" or "_".', $name));
            }
        }

        if (!\array_key_exists($default, $stylesheets)) {
            throw new \InvalidArgumentException(\sprintf('Unknown default theme "%s": add it under "beacon_admin.theme.stylesheets".', $default));
        }

        $configurator->services()
            ->set(ThemeExtension::class)
            ->args([$default, $stylesheets])
            ->tag('twig.extension');
    }
}
