<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $guarded = [];

    protected $casts = ['before' => 'array', 'after' => 'array'];

    public $timestamps = false;
}
