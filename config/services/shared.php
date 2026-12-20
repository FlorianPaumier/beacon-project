<?php

declare(strict_types=1);

use Devgeek\BeaconAdmin\Shared\Application\Port\Authorizer;
use Devgeek\BeaconAdmin\Shared\Application\Port\HtmlSanitizer;
use Devgeek\BeaconAdmin\Shared\Application\Port\ServiceArgumentResolver;
use Devgeek\BeaconAdmin\Shared\Application\Port\UrlGenerator;
use Devgeek\BeaconAdmin\Shared\Application\Port\ValueEvaluator;
use Devgeek\BeaconAdmin\Shared\Domain\ColorRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\IconRegistry;
use Devgeek\BeaconAdmin\Shared\Domain\SharedIconAlias;
use Devgeek\BeaconAdmin\Shared\Infrastructure\ArgumentResolverChain;
use Devgeek\BeaconAdmin\Shared\Infrastructure\LocatorServiceArgumentResolver;
use Devgeek\BeaconAdmin\Shared\Infrastructure\SecurityAuthorizer;
use Devgeek\BeaconAdmin\Shared\Infrastructure\SymfonyHtmlSanitizer;
use Devgeek\BeaconAdmin\Shared\Infrastructure\SymfonyUrlGenerator;
use Devgeek\BeaconAdmin\Shared\UI\Live\Toasts;
use Devgeek\BeaconAdmin\Shared\UI\Render\DefinitionRenderer;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ReferenceConfigurator;
use Symfony\Component\DependencyInjection\Reference;

/*
 * Services of the Shared context: registries, the evaluation, security and sanitizing ports, and the UI kit.
 * $settings is the validated bundle configuration prepared by BeaconAdminBundle.
 */
return static function (ContainerConfigurator $configurator, ContainerBuilder $container, array $settings): void {
    $icons = $settings['icons'];
    $colors = $settings['colors'];

    $configurator->services()
        ->set(IconRegistry::class)
        ->args([SharedIconAlias::cases(), $icons])
        ->set(ColorRegistry::class)
        ->factory([ColorRegistry::class, 'create'])
        ->args([$colors]);

    $references = [];

    foreach ($settings['closure_services'] as $id) {
        $references[$id] = new Reference($id);
    }

    $configurator->services()
        ->set(LocatorServiceArgumentResolver::class)
        ->args([ServiceLocatorTagPass::register($container, $references)])
        ->alias(ServiceArgumentResolver::class, LocatorServiceArgumentResolver::class)
        ->set(ArgumentResolverChain::class)
        ->args([new ReferenceConfigurator(ServiceArgumentResolver::class)])
        ->alias(ValueEvaluator::class, ArgumentResolverChain::class);

    // Security is optional at runtime: without a checker or a token, the Authorizer refuses everything.
    $configurator->services()
        ->set(SecurityAuthorizer::class)
        ->args([
            new Reference('security.authorization_checker', ContainerInterface::NULL_ON_INVALID_REFERENCE),
            new Reference('security.token_storage', ContainerInterface::NULL_ON_INVALID_REFERENCE),
        ])
        ->alias(Authorizer::class, SecurityAuthorizer::class)
        ->set(SymfonyHtmlSanitizer::class)
        ->alias(HtmlSanitizer::class, SymfonyHtmlSanitizer::class)
        ->set(SymfonyUrlGenerator::class)
        ->args([new Reference('router')])
        ->alias(UrlGenerator::class, SymfonyUrlGenerator::class);

    // Renderers of any context join bk_render() by implementing the interface.
    $container->registerForAutoconfiguration(DefinitionRenderer::class)->addTag('beacon_admin.definition_renderer');

    $components = $configurator->services()->defaults()->autowire()->autoconfigure();
    $components->load('Devgeek\\BeaconAdmin\\Shared\\UI\\', \dirname(__DIR__, 2).'/src/Shared/UI/**/*{.php}')
        ->exclude([\dirname(__DIR__, 2).'/src/Shared/UI/**/{._*,Has*}', \dirname(__DIR__, 2).'/src/Shared/UI/Builder']);
    $configurator->services()->get(Toasts::class)->arg('$max', $settings['toasts_max']);
};
