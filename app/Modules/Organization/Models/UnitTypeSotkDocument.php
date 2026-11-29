<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;

class UnitTypeSotkDocument extends Model
{
    protected $guarded = [];

    public function type()
    {
        return $this->belongsTo(UnitType::class, 'unit_type_id');
    }
}
