<?php

declare(strict_types=1);

namespace Devgeek\BeaconAdmin\Resource\UI;

use Devgeek\BeaconAdmin\Panel\UI\Panels;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** @internal */
final class InspectCommand extends Command
{
    /** @throws \Throwable */
    public function __construct(
        private readonly ?Panels $panels,
        private readonly bool $resources
    ) {
        parent::__construct($resources ? 'beacon:resources' : 'beacon:panels');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $panels = $this->panels->all ?? [];
        if ([] === $panels) {
            $output->writeln('No panels registered. Run beacon:install and make:beacon:panel Admin.');

            return self::FAILURE;
        }
        foreach ($panels as $panel) {
            if (!$this->resources) {
                $output->writeln(implode(' ', [
                    $panel->key,
                    $panel->path,
                    $panel->ability->attribute(),
                    implode(', ', array_keys($panel->pages)),
                ]));

                continue;
            }
            foreach ($panel->pages as $page) {
                if (!$page instanceof ResourceDefinition) {
                    continue;
                }
                $output->writeln(implode(' ', [
                    $panel->key.'/'.$page->key,
                    $page->store::class,
                    $page->ability->attribute(),
                    implode(', ', array_keys($page->actions)),
                ]));
            }
        }

        return self::SUCCESS;
    }
}
