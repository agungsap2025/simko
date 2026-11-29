<?php

namespace App\Modules\Integration\Models;

use Illuminate\Database\Eloquent\Model;

class Snapshot extends Model
{
    protected $guarded = [];

    protected $casts = ['fetched_at' => 'datetime', 'approved_at' => 'datetime'];

    public $timestamps = false;

    protected static function booted(): void
    {
        static::updating(function ($row) {
            if ($row->getOriginal('approved_at')) {
                throw new \LogicException('Snapshot disahkan tidak dapat diubah.');
            }
        });
        static::deleting(function ($row) {
            if ($row->approved_at) {
                throw new \LogicException('Snapshot disahkan tidak dapat dihapus.');
            }
        });
    }
}
