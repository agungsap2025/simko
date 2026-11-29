<?php

namespace App\Modules\Integration\Jobs;

use App\Modules\Integration\Connectors\SimantukuConnector;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncSimantuku implements ShouldQueue
{
    use Queueable;

    public $tries = 1;

    public $timeout = 600;

    public function __construct(public ?array $allowedUnits = null) {}

    public function handle(SimantukuConnector $connector): void
    {
        $connector->sync(allowedUnits: $this->allowedUnits);
    }
}
