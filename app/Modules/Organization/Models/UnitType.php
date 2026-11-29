<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;

class UnitType extends Model
{
    protected $guarded = [];

    protected $casts = [];

    public function sotkDocuments()
    {
        return $this->hasMany(UnitTypeSotkDocument::class);
    }

    public function latestSotk()
    {
        return $this->hasOne(UnitTypeSotkDocument::class)->latestOfMany();
    }
}
