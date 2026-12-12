<?php

declare(strict_types=1);

namespace Bone\Tests\Fake;

use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

trait RecordsProcesses
{
    public array $processes = [];
    private bool $succeeds = true;

    public function runProcess(SymfonyStyle $io, array $args): Process
    {
        $this->processes[] = $args;
        $process = new class($args, $this->succeeds) extends Process {
            private bool $succeeds;
            public function __construct(array $args, bool $succeeds) {
                $this->succeeds = $succeeds;
                parent::__construct($args);
            }
            public function isSuccessful(): bool {
                return $this->succeeds;
            }
        };

        // recorded, never run: no real composer or vendor/bin/bone in a test
        return $process;
    }

    public function setSucceeds(bool $succeeds): void
    {
        $this->succeeds = $succeeds;
    }
}
