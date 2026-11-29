<?php

namespace App\Modules\Integration\Models;

use Illuminate\Database\Eloquent\Model;

class SyncRun extends Model
{
    protected $guarded = [];

    protected $casts = ['unit_ids'=>'array','unit_counts'=>'array'];

    public $timestamps = false;
}
