<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $guarded = [];

    protected $casts = [];

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }
}
