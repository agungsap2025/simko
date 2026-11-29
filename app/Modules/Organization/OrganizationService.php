<?php

namespace App\Modules\Organization;

use App\Modules\Core\Audit;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationService
{
    public function save(array $data, ?Unit $unit = null): Unit
    {
        return DB::transaction(function () use ($data, $unit) {
            $typeId = $data['unit_type_id'] ?? $unit?->unit_type_id;
            if ($typeId && ! UnitType::whereKey($typeId)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['unit_type_id' => 'Jenis unit tidak tersedia atau telah dihapus.']);
            }

            Unit::query()->orderBy('id')->lockForUpdate()->get(['id', 'parent_id']);
            if ($unit && $typeId && DB::table('appointments')->join('positions', 'positions.id', '=', 'appointments.position_id')->where('appointments.unit_id', $unit->id)->whereNotNull('positions.unit_type_id')->where('positions.unit_type_id', '!=', $typeId)->exists()) {
                throw ValidationException::withMessages(['unit_type_id' => 'Jenis unit tidak dapat diubah karena terdapat penempatan jabatan dengan jenis berbeda. Ubah penempatan pejabat terlebih dahulu.']);
            }
            $parent = $data['parent_id'] ?? null;
            $seen = [];
            while ($parent) {
                if (($unit && $parent == $unit->id) || in_array($parent, $seen)) {
                    throw ValidationException::withMessages(['parent_id' => 'Hierarki melingkar tidak diperbolehkan.']);
                }$seen[] = $parent;
                $parent = Unit::findOrFail($parent)->parent_id;
            }$unit ??= new Unit;
            $before = $unit->exists ? $unit->toArray() : null;
            $unit->fill($data)->save();
            Audit::record($before ? 'updated' : 'created', $unit, $before);

            return $unit;
        });
    }
}
