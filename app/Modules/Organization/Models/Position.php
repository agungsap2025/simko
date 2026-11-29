<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class Position extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    public function type()
    {
        return $this->belongsTo(UnitType::class, 'unit_type_id');
    }

    public function sotkDocuments()
    {
        return $this->hasMany(PositionSotkDocument::class);
    }

    public function latestSotk()
    {
        return $this->hasOne(PositionSotkDocument::class)->latestOfMany();
    }

    protected static function booted(): void
    {
        static::deleting(function (self $position) {
            $count = Appointment::where('position_id', $position->id)->count();
            if ($count) {
                throw ValidationException::withMessages(['delete' => 'Jabatan masih digunakan oleh '.$count.' penempatan pejabat. Hapus atau ubah penempatan terkait terlebih dahulu.']);
            }
        });
    }
}
