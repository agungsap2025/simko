<?php

namespace App\Modules\Organization;

use App\Modules\Core\Audit;
use App\Modules\Organization\Models\Appointment;
use App\Modules\Organization\Models\Position;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function save(Appointment $appointment, array $data): void
    {
        DB::transaction(function () use ($appointment, $data) {
            $unit = Unit::findOrFail($data['unit_id']);
            UnitType::whereKey($unit->unit_type_id)->lockForUpdate()->firstOrFail();
            $position = Position::whereKey($data['position_id'])->lockForUpdate()->first();
            $unit = Unit::whereKey($unit->id)->lockForUpdate()->firstOrFail();
            if (! $position || ! $position->unit_type_id || $position->unit_type_id != $unit->unit_type_id) {
                throw ValidationException::withMessages(['position_id' => 'Jabatan tidak sesuai dengan jenis unit yang dipilih. Lengkapi pemetaan jabatan pada menu Jabatan terlebih dahulu.']);
            }
            $before = $appointment->exists ? $appointment->toArray() : null;
            $appointment->fill($data)->save();
            Audit::record($before ? 'updated' : 'created', $appointment, $before);
        });
    }
}
