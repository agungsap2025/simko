<?php

namespace App\Modules\Core;

use App\Models\User;
use App\Modules\Core\Models\Period;
use App\Modules\Core\Models\Role;
use App\Modules\Core\Models\Setting;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\ExternalIdentifier;
use App\Modules\Organization\Models\Appointment;
use App\Modules\Organization\Models\Position;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use App\Modules\QualityDocument\Models\DocumentCategory;

class ResourceCatalog
{
    public static function all(): array
    {
        return [
            'jenis-unit' => ['Jenis Unit', UnitType::class, 'organization.manage', true, ['name' => 'Nama', 'category' => 'Kelompok statistik']],
            'unit' => ['Unit Kerja', Unit::class, 'organization.manage', false, ['name' => 'Nama', 'code' => 'Kode internal', 'unit_type_id' => 'Jenis unit', 'parent_id' => 'Induk', 'profile' => 'Profil', 'duties' => 'Tugas dan fungsi', 'authority' => 'Kewenangan', 'active' => 'Aktif']],
            'jabatan' => ['Jabatan', Position::class, 'organization.manage', true, ['name' => 'Nama', 'unit_type_id' => 'Jenis Unit', 'description' => 'Deskripsi']],
            'pejabat' => ['Pejabat', Appointment::class, 'organization.manage', false, ['unit_id' => 'Unit', 'position_id' => 'Jabatan', 'person_name' => 'Nama pejabat', 'starts_on' => 'Mulai', 'ends_on' => 'Selesai']],
            'pengguna' => ['Pengguna', User::class, 'administration.manage', true, ['name' => 'Nama', 'email' => 'Email', 'password' => 'Password baru', 'active' => 'Aktif']],
            'role' => ['Role dan Hak Akses', Role::class, 'administration.manage', true, ['name' => 'Nama', 'permissions' => 'Hak akses', 'global_access' => 'Akses semua unit']],
            'periode' => ['Periode Akademik', Period::class, 'administration.manage', true, ['name' => 'Tahun / semester', 'starts_on' => 'Mulai', 'ends_on' => 'Selesai', 'active' => 'Aktif']],
            'pengaturan' => ['Pengaturan', Setting::class, 'administration.manage', true, ['key' => 'Kunci', 'value' => 'Nilai']],
            'sumber' => ['Sumber Data', DataSource::class, 'integration.manage', true, ['name' => 'Nama', 'code' => 'Kode', 'url' => 'URL sumber', 'active' => 'Aktif', 'scheduled' => 'Sinkronisasi terjadwal', 'permission_confirmed' => 'Izin pengelola dikonfirmasi', 'extraction_validated' => 'Ekstraksi telah divalidasi']],
            'pemetaan' => ['Pemetaan Identitas Eksternal', ExternalIdentifier::class, 'integration.manage', false, ['unit_id' => 'Unit', 'data_source_id' => 'Sumber', 'external_id' => 'ID eksternal', 'external_url' => 'URL eksternal']],
            'kategori' => ['Kategori Dokumen', DocumentCategory::class, 'documents.manage', true, ['name' => 'Nama']],
        ];
    }

    public static function get(string $key): array
    {
        return self::all()[$key] ?? abort(404);
    }
}
