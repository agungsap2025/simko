<?php

namespace App\Modules\Organization;

use App\Modules\Core\Audit;
use App\Modules\Organization\Models\Unit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationService
{
    public function save(array $data, ?Unit $unit = null): Unit
    {
        return DB::transaction(function () use ($data, $unit) {
            $typeId=$data['unit_type_id']??$unit?->unit_type_id;
            if($typeId&&!\App\Modules\Organization\Models\UnitType::whereKey($typeId)->lockForUpdate()->first())throw ValidationException::withMessages(['unit_type_id'=>'Jenis unit tidak tersedia atau telah dihapus.']);
            Unit::query()->orderBy('id')->lockForUpdate()->get(['id', 'parent_id']);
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
