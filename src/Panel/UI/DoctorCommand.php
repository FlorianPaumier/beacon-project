<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Panel\UI;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'beacon:doctor', description: 'Check Beacon installation and optional extensions')]
final class DoctorCommand extends Command
{
    /** @throws \Throwable */
    public function __construct(
        private readonly string $project
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $status = self::SUCCESS;
        foreach ([
            'config/packages/beacon_panels.php' => 'Run beacon:install or verify manual panel registration.',
            'config/routes/beacon_panels.yaml' => 'Run beacon:install or verify the PanelController route loader.',
            'importmap.php' => 'Configure the AssetMapper app entrypoint.',
            'assets/controllers.json' => 'Enable the Beacon and Live Stimulus controllers.',
        ] as $path => $help) {
            if (
                is_file($this->project.'/'.$path)
                || (
                    str_starts_with($path, 'config/')
                    && InstallCommand::manuallyConfigured($this->project, $path)
                )
            ) {
                continue;
            }
            $output->writeln($path.' missing. '.$help);
            $status = self::FAILURE;
        }
        foreach ([
            'Maker' => 'Symfony\Bundle\MakerBundle\MakerBundle',
            'ORM' => 'Doctrine\ORM\EntityManager',
            'Security' => 'Symfony\Bundle\SecurityBundle\SecurityBundle',
        ] as $name => $class) {
            $output->writeln($name.(class_exists($class) ? ' installed' : ' unavailable'));
        }
        $output->writeln(
            'Verify firewall coverage for panel paths and /_components. Grant panel and record permissions through voters.'
        );

        return $status;
    }
}
