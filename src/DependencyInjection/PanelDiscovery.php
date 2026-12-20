<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\DependencyInjection;

use Devgeek\BeaconAdmin\Resource\Application\RecordStore;
use Devgeek\BeaconAdmin\Resource\UI\ResourceDefinition;
use Symfony\Component\Config\Resource\GlobResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;

/** @internal */
final class PanelDiscovery
{
    /** @throws \Throwable */
    public static function load(ContainerConfigurator $container, ContainerBuilder $builder, string $config): void
    {
        $container->import(dirname(__DIR__, levels: 2).'/config/panels.php');
        $root = $config.'/beacon';
        // Makers can create several files in the same timestamp tick as the container.
        foreach (['/beacon/pages/*.php', '/beacon/panels/*.php', '/beacon/*.php'] as $pattern) {
            $builder->addResource(new GlobResource($config, $pattern, recursive: false));
        }
        $builder->addResource(new GlobResource(dirname($config), '/src/Admin/*Store.php', recursive: false));
        $pages = [];
        foreach (self::files($root.'/pages/[a-z]*.php') as $file) {
            $container->import($file);
            $pages[] = new Reference('beacon.page.'.basename($file, suffix: '.php'));
        }
        foreach (self::files($root.'/panels/[a-z]*.php') as $file) {
            $container->import($file);
        }
        if (!$builder->hasDefinition('beacon.panel.admin')) {
            return;
        }
        foreach (self::files(dirname($config).'/src/Admin/*Store.php') as $store) {
            $name = basename($store, suffix: '.php');
            $key = strtolower(substr($name, offset: 0, length: -5));
            $file = $root.'/'.$key.'.php';
            if (is_file($file)) {
                $id = 'beacon.resource.'.$key;
                $builder->register($id, ResourceDefinition::class)
                    ->setFactory([self::class, 'resource'])
                    ->setArguments([$file, new Reference('App\\Admin\\'.$name)]);
                $pages[] = new Reference($id);
            }
        }
        $panel = $builder->getDefinition('beacon.panel.admin');
        // @mago-expect analysis:mixed-assignment
        $current = $panel->getArguments()[3] ?? [];
        if (is_array($current)) {
            $panel->setArgument(3, array_merge($current, $pages));
        }
    }

    /**
     * @return list<string>
     *
     * @throws \RuntimeException
     */
    private static function files(string $pattern): array
    {
        $files = glob($pattern);

        return false === $files ? throw new \RuntimeException('Cannot read '.$pattern) : $files;
    }

    /** @throws \Throwable */
    public static function resource(string $file, object $store): ResourceDefinition
    {
        /** @var \Closure(object):ResourceDefinition $factory */
        $factory = require $file;

        if ($store instanceof RecordStore) {
            return $factory($store);
        }
        if (!is_callable($store)) {
            throw new \InvalidArgumentException('Expected a RecordStore or an invokable query provider.');
        }

        return $factory(\Closure::fromCallable($store));
    }
}
