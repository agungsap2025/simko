<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Role;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\ExternalIdentifier;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use App\Modules\QualityDocument\Models\DocumentCategory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $types = [];
        foreach (['Fakultas', 'Departemen', 'Program Studi'] as $n) {
            $types[$n] = UnitType::firstOrCreate(['name' => $n], ['category'=>match($n){'Fakultas'=>'faculty','Departemen'=>'department','Program Studi'=>'program',default=>'other'}])->id;
        }
        $f = Unit::firstOrCreate(['code' => 'FTUP'], ['name' => 'Fakultas Teknik Universitas Pancasila', 'unit_type_id' => $types['Fakultas']]);
        $groups = [['DRIPL', 'Departemen Rekayasa Infrastruktur Perkotaan dan Lingkungan', [['S1 Arsitektur', '23201'], ['S1 Teknik Sipil', '22201'], ['S1 Teknik Perkeretaapian', '23301'], ['S2 Magister Rekayasa Infrastruktur dan Lingkungan', '22104'], ['Program Profesi Arsitektur', '23906']]], ['DRSTI', 'Departemen Rekayasa Sistem dan Teknologi Industri', [['D3 Teknik Mesin', '21401'], ['D3 Teknik Elektronika', '20401'], ['S1 Teknik Mesin', '21201'], ['S2 Teknik Mesin', '21101'], ['S3 Teknik Mesin', '21002'], ['S1 Informatika', '55201'], ['S1 Teknik Elektro', '20201'], ['S1 Teknik Industri', '26201']]]];
        $s = DataSource::firstOrCreate(['code' => 'simantuku'], ['name' => 'SIMANTUKU', 'url' => 'https://simantuku.univpancasila.ac.id', 'connector' => 'simantuku', 'active' => true]);
        ExternalIdentifier::firstOrCreate(['data_source_id'=>$s->id,'external_id'=>'faculty:TEKNIK'],['unit_id'=>$f->id]);
        foreach ($groups as [$code,$name,$list]) {
            $d = Unit::firstOrCreate(['code' => $code], ['name' => $name, 'unit_type_id' => $types['Departemen'], 'parent_id' => $f->id]);
            foreach ($list as [$n,$dikti]) {
                $u = Unit::firstOrCreate(['code' => 'FTUP-'.$dikti], ['name' => $n, 'unit_type_id' => $types['Program Studi'], 'parent_id' => $d->id]);
                ExternalIdentifier::firstOrCreate(['data_source_id' => $s->id, 'external_id' => $dikti], ['unit_id' => $u->id]);
            }
        }
        foreach (['neosiaK' => 'NeoSIAK', 'neosisdam' => 'NeoSISDAM'] as $code => $n) {
            DataSource::firstOrCreate(['code' => strtolower($code)], ['name' => $n, 'url' => 'https://univpancasila.ac.id', 'active' => false]);
        }
        $read = ['dashboard.view', 'organization.view', 'documents.view', 'integration.view'];
        foreach (['Super Administrator', 'Pimpinan Fakultas', 'Pimpinan Departemen', 'Pimpinan Program Studi', 'Operator Unit', 'Penjaminan Mutu'] as $n) {
            Role::firstOrCreate(['name' => $n], ['permissions' => $n === 'Super Administrator' ? ['*'] : ($n === 'Operator Unit' ? array_merge($read, ['organization.manage', 'documents.manage']) : $read), 'global_access' => $n === 'Super Administrator']);
        }
        foreach (['SOTK', 'Renstra', 'Kebijakan', 'Standar SPMI', 'SOP', 'Formulir', 'Pedoman', 'Instruksi kerja', 'Kriteria IABEE', 'Dokumen lainnya'] as $n) {
            DocumentCategory::firstOrCreate(['name' => $n]);
        }
    }
}
