<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class HorizonWorkerOptionsTest extends TestCase
{
    /**
     * horizon:work extends the framework's queue:work but declares its own
     * signature, while the inherited handler reads every queue:work option.
     * When the framework adds an option Horizon lacks, every worker dies on
     * boot and the queue silently stops (Horizon < 5.47 with
     * --stop-when-empty-for).
     */
    public function test_horizon_worker_accepts_every_queue_work_option(): void
    {
        $commands = Artisan::all();
        $queueOptions = array_keys($commands['queue:work']->getDefinition()->getOptions());
        $horizonOptions = array_keys($commands['horizon:work']->getDefinition()->getOptions());

        $this->assertSame([], array_values(array_diff($queueOptions, $horizonOptions)));
    }
}
