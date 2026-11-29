<?php

namespace App\Modules\Organization;

use App\Modules\Core\Audit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SotkService
{
    public function saveType(UnitType $type, array $data, ?UploadedFile $file): void
    {
        unset($data['sotk_file']);
        $path = null;
        if ($file) {
            $handle = fopen($file->getRealPath(), 'rb');
            $header = fread($handle, 5);
            fclose($handle);
            if ($header !== '%PDF-') {
                throw ValidationException::withMessages(['sotk_file' => 'Dokumen SOTK harus berupa berkas PDF yang valid.']);
            }$path = $file->store('organization/sotk', 'local');
            if (! $path) {
                throw ValidationException::withMessages(['sotk_file' => 'Dokumen gagal disimpan. Silakan coba kembali.']);
            }
        }
        try {
            DB::transaction(function () use ($type, $data, $file, $path) {
                if($type->exists)$type=UnitType::whereKey($type->id)->lockForUpdate()->firstOrFail();
                $before = $type->exists ? $type->toArray() : null;
                $type->fill($data)->save();
                Audit::record($before ? 'updated' : 'created', $type, $before);
                if ($file) {
                    $document = $type->sotkDocuments()->create(['path' => $path, 'original_name' => preg_replace('/[\x00-\x1F\x7F]/u', '', basename($file->getClientOriginalName())), 'size_bytes' => $file->getSize(), 'sha256' => hash_file('sha256', $file->getRealPath()), 'uploaded_by' => auth()->id()]);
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
