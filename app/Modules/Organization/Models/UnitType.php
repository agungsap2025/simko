<?php

namespace App\Modules\Organization\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class UnitType extends Model
{
    use SoftDeletes;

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

    protected static function booted(): void
    {
        static::deleting(function (self $type) {
            $count = Unit::where('unit_type_id', $type->id)->count();
            if ($count > 0) {
                throw ValidationException::withMessages(['delete' => 'Jenis unit ini masih digunakan oleh '.$count.' unit kerja. Ubah jenis unit pada unit kerja terkait terlebih dahulu.']);
            }
        });
    }
}
