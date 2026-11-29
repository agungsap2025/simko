<?php

namespace App\Modules\Integration\Models;

use Illuminate\Database\Eloquent\Model;

class DataSource extends Model
{
    protected $guarded = [];

    protected $casts = ['active' => 'boolean', 'scheduled' => 'boolean', 'permission_confirmed' => 'boolean', 'extraction_validated' => 'boolean'];
}
