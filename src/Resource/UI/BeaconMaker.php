<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Symfony\Bundle\MakerBundle\ConsoleStyle;
use Symfony\Bundle\MakerBundle\DependencyBuilder;
use Symfony\Bundle\MakerBundle\Exception\RuntimeCommandException;
use Symfony\Bundle\MakerBundle\Generator;
use Symfony\Bundle\MakerBundle\InputConfiguration;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;

/** @internal */
abstract class BeaconMaker extends AbstractMaker
{
    /** @throws \Symfony\Component\Console\Exception\InvalidArgumentException */
    #[\Override]
    public function configureCommand(Command $command, InputConfiguration $inputConfig): void
    {
        $command->addArgument('name', InputArgument::REQUIRED, 'Name (letters, digits and underscores)');
    }

    #[\Override]
    public function configureDependencies(DependencyBuilder $dependencies): void
    {
    }

    /**
     * @throws RuntimeCommandException
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    #[\Override]
    final public function generate(InputInterface $input, ConsoleStyle $io, Generator $generator): void
    {
        $parameters = $this->parameters($input);
        $key = $parameters['key'];
        $files = $this->files($key);
        foreach ($files as $path => $template) {
            if (array_key_exists('fields', $parameters)) {
                $template = 'entity.tpl.php';
            }
            $generator->generateFile($path, dirname(__DIR__, levels: 3).'/config/maker/'.$template, $parameters);
        }
        $generator->writeChanges();
        $this->writeSuccessMessage($io);
        $io->text($this->nextStep($key));
    }

    /**
     * @return array{key:string,label:string,fields?:array<string,mixed>,title?:string}
     *
     * @throws RuntimeCommandException
     * @throws \Symfony\Component\Console\Exception\InvalidArgumentException
     */
    protected function parameters(InputInterface $input): array
    {
        // @mago-expect analysis:mixed-assignment
        $name = $input->getArgument('name');
        if (!is_string($name) || !preg_match('/^[A-Za-z][A-Za-z0-9_]*\z/', $name)) {
            throw new RuntimeCommandException('Use a letter followed by letters, digits or underscores.');
        }

        return ['key' => strtolower($name), 'label' => $name];
    }

    /** @return non-empty-array<string, string> Output paths mapped to maker templates. */
    abstract protected function files(string $key): array;

    abstract protected function nextStep(string $key): string;
}
