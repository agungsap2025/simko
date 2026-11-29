<?php

namespace App\Modules\Organization;

use App\Modules\Core\Audit;
use App\Modules\Organization\Models\Position;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SotkService
{
    public function saveType(UnitType $type, array $data, ?UploadedFile $file): void
    {
        $this->saveOwner($type, $data, $file);
    }

    public function savePosition(Position $position, array $data, ?UploadedFile $file): void
    {
        $this->saveOwner($position, $data, $file);
    }

    private function saveOwner(UnitType|Position $owner, array $data, ?UploadedFile $file): void
    {
        unset($data['sotk_file']);
        $path = null;
        if ($file) {
            $handle = fopen($file->getRealPath(), 'rb');
            $header = fread($handle, 5);
            fclose($handle);
            if ($header !== '%PDF-') {
                throw ValidationException::withMessages(['sotk_file' => 'Dokumen SOTK harus berupa berkas PDF yang valid.']);
            }$path = $file->store($owner instanceof Position ? 'organization/position-sotk' : 'organization/sotk', 'local');
            if (! $path) {
                throw ValidationException::withMessages(['sotk_file' => 'Dokumen gagal disimpan. Silakan coba kembali.']);
            }
        }
        try {
            DB::transaction(function () use ($owner, $data, $file, $path) {
                if ($owner instanceof Position) {
                    $unitType = UnitType::whereKey($data['unit_type_id'])->lockForUpdate()->first();
                    if (! $unitType) {
                        throw ValidationException::withMessages(['unit_type_id' => 'Jenis unit tidak tersedia atau telah diarsipkan.']);
                    }

                }
                if ($owner->exists) {
                    $owner = $owner::whereKey($owner->id)->lockForUpdate()->firstOrFail();
                }
                if ($owner instanceof Position) {
                    if ($owner->exists && DB::table('appointments')->join('units', 'units.id', '=', 'appointments.unit_id')->where('appointments.position_id', $owner->id)->where('units.unit_type_id', '!=', $unitType->id)->exists()) {
                        throw ValidationException::withMessages(['unit_type_id' => 'Jenis unit tidak dapat diubah karena jabatan sudah ditempatkan pada unit dengan jenis berbeda. Ubah penempatan pejabat terlebih dahulu.']);
                    }
                }
                $before = $owner->exists ? $owner->toArray() : null;
                $owner->fill($data)->save();
                Audit::record($before ? 'updated' : 'created', $owner, $before);
                if ($file) {
                    $document = $owner->sotkDocuments()->create(['path' => $path, 'original_name' => preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())), 'size_bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => auth()->id()]);
                    Audit::record('sotk.uploaded', $document);
                }
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }throw $e;
        }
    }
}
