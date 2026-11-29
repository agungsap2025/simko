<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

class Period extends Model
{
    protected $guarded = [];

    protected $casts = ['active' => 'boolean'];
}
