<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Resource\Application\ResourceMetadata;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

final class MakeResource extends BeaconMaker
{
    public function __construct(
        private readonly ?ResourceMetadata $metadata = null
    ) {
    }

    /** @throws \Symfony\Component\Console\Exception\InvalidArgumentException */
    #[\Override]
    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        parent::configureCommand($command, $inputConfig);
        $command->addOption('plain', null, InputOption::VALUE_NONE, 'Generate a custom RecordStore factory')
            ->addOption('title', null, InputOption::VALUE_REQUIRED, 'Mapped record title field');
    }

    /**
     * @throws RuntimeCommandException
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    #[\Override]
    protected function parameters(InputInterface $input): array
    {
        $parameters = parent::parameters($input);
        $entity = 'App\\Entity\\'.$parameters['label'];
        if (null === $this->metadata || true === $input->getOption('plain') || !class_exists($entity)) {
            return $parameters;
        }
        try {
            $fields = $this->metadata->fields($entity);
        } catch (\Throwable $error) {
            throw new RuntimeCommandException($error->getMessage().' Use --plain for a custom store.');
        }
        $titles = array_intersect(['name', 'title', 'label'], array_keys($fields));
        // @mago-expect analysis:mixed-assignment
        $title = $input->getOption('title') ?? (1 === count($titles) ? reset($titles) : null);
        if (!is_string($title) || !array_key_exists($title, $fields)) {
            throw new RuntimeCommandException('Choose a visible mapped field with --title or use --plain.');
        }

        return $parameters + ['fields' => $fields, 'title' => $title];
    }

    #[\Override]
    public static function getCommandName(): string
    {
        return 'make:beacon:resource';
    }

    public static function getCommandDescription(): string
    {
        return 'Create a Beacon resource factory for a scoped RecordStore';
    }

    #[\Override]
    protected function files(string $key): array
    {
        return [
            "config/beacon/{$key}.php" => 'resource.tpl.php',
        ];
    }

    #[\Override]
    protected function nextStep(string $key): string
    {
        return "For Admin discovery add an App\\Admin store matching {$key} with the Store suffix. For manual registration pass a scoped QueryBuilder or RecordStore to config/beacon/{$key}.php.";
    }
}
