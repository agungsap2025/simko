<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $guarded = [];

    protected $casts = ['permissions' => 'array', 'global_access' => 'boolean'];
}
