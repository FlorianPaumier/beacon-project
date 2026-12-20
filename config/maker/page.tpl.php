<?php echo "<?php\n"; ?>

declare(strict_types=1);

use Devgeek\BeaconAdmin\Panel\UI\Page;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->services()->set('beacon.page.<?php echo $key; ?>', Page::class)
        ->args(['<?php echo $key; ?>', '<?php echo $label; ?>', 'beacon/pages/<?php echo $key; ?>.html.twig']);
};
