<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(name: 'beacon:install', description: 'Register panel discovery and routes in a Symfony Flex application')]
final class InstallCommand extends Command
{
    private const array FILES = [
        'packages/beacon_panels.php' => <<<'CONFIG'
            <?php

            declare(strict_types=1);

            use Devgeek\BeaconAdmin\DependencyInjection\PanelDiscovery;
            use Symfony\Component\DependencyInjection\ContainerBuilder;
            use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

            return static function (ContainerConfigurator $container, ContainerBuilder $builder): void {
                PanelDiscovery::load($container, $builder, dirname(__DIR__));
            };
            CONFIG,
        'routes/beacon_panels.yaml' => <<<'CONFIG'
            beacon_panels:
                resource: 'Devgeek\BeaconAdmin\Panel\UI\PanelController::routes'
                type: service
            CONFIG,
    ];

    /** @throws \Throwable */
    public function __construct(
        private readonly string $project
    ) {
        parent::__construct();
    }

    public static function manuallyConfigured(string $project, string $path): bool
    {
        $routes = str_starts_with($path, 'config/routes/');
        $name = $routes ? 'routes' : 'services';
        $marker = $routes ? 'PanelController::routes' : 'beacon-admin/config/panels.php';
        foreach (['yaml', 'yml', 'php', 'xml'] as $extension) {
            $file = $project.'/config/'.$name.'.'.$extension;
            if (is_file($file) && str_contains((string) file_get_contents($file), $marker)) {
                return true;
            }
        }

        return false;
    }

    /** @throws \Throwable */
    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $files = [];
        foreach (self::FILES as $path => $source) {
            if (self::manuallyConfigured($this->project, 'config/'.$path)) {
                $output->writeln('Manual configuration detected. Skipping '.$path);

                continue;
            }
            $file = $this->project.'/config/'.$path;
            if (!file_exists($file) && !is_link($file)) {
                if (array_any(
                    [dirname($file, 2), dirname($file)],
                    static fn (string $directory): bool => !is_dir($directory) && (file_exists($directory) || is_link($directory))
                )) {
                    $output->writeln('<error>Configuration directory is blocked for '.$path.'. No files changed.</error>');

                    return self::FAILURE;
                }
                $files[$file] = $source."\n";

                continue;
            }
            if (!is_file($file) || $source."\n" !== file_get_contents($file)) {
                $output->writeln('<error>Existing configuration differs in '.$path.'. No files changed.</error>');

                return self::FAILURE;
            }
        }
        $filesystem = new Filesystem();
        foreach ($files as $file => $content) {
            $filesystem->dumpFile($file, $content);
            $output->writeln('Created '.$file);
        }
        $output->writeln(
            'Run make:beacon:panel Admin and beacon:doctor. Protect /admin and /_components with the same firewall and configure voters.'
        );

        return self::SUCCESS;
    }
}
