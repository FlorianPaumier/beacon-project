<?php echo "<?php\n"; ?>

declare(strict_types=1);

use Devgeek\BeaconAdmin\Panel\UI\Panel;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $container->services()->set('beacon.panel.<?php echo $key; ?>', Panel::class)
        ->args(['<?php echo $key; ?>', '/<?php echo $key; ?>', '<?php echo $label; ?>', [
            // service('beacon.page.settings'),
        ]])
        ->tag('beacon.panel');
};
