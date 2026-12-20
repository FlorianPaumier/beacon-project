<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Tests\Support;

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;

/** @internal The test kernel with Symfony's security services and one voter. */
class SecurityTestKernel extends TestKernel
{
    /** @throws \Symfony\Component\DependencyInjection\Exception\InvalidArgumentException */
    #[\Override]
    protected function configureContainer(ContainerConfigurator $container): void
    {
        parent::configureContainer($container);

        $services = $container->services();
        $services->set('security.token_storage', PersistentTokenStorage::class)->public();
        $services->set(GrantingVoter::class);
        $services->set('test.access_decision_manager', AccessDecisionManager::class)->args([[service(
            GrantingVoter::class
        )]]);
        $services->set('security.authorization_checker', AuthorizationChecker::class)
            ->args([service('security.token_storage'), service('test.access_decision_manager')])
            ->public();
    }
}
