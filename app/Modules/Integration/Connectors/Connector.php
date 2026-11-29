<?php

namespace App\Modules\Integration\Connectors;

interface Connector
{
    public function sync(?string $prodi = null, bool $dryRun = false, ?array $allowedUnits = null): array;
}
