<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;

class PositionSotkDocument extends Model
{
    protected $guarded = [];

    public function position()
    {
        return $this->belongsTo(Position::class);
    }
}
