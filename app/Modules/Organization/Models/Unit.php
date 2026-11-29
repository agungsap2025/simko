<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $guarded = [];

    protected $casts = ['active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function type()
    {
        return $this->belongsTo(UnitType::class, 'unit_type_id');
    }
}
