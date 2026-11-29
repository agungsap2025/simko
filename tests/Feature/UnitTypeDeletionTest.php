<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnitTypeDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $user = User::factory()->create(['active' => true]);
        Membership::create(['user_id' => $user->id, 'role_id' => Role::where('global_access', true)->firstOrFail()->id, 'unit_id' => Unit::where('code', 'FTUP')->firstOrFail()->id]);
        $this->actingAs($user);
    }

    public function test_unused_type_with_pdf_can_be_archived_and_pdf_remains_accessible_to_admin(): void
    {
        $this->post('/master/jenis-unit', ['name' => 'SOTK Program Studi', 'category' => 'other', 'sotk_file' => UploadedFile::fake()->createWithContent('sotk.pdf', "%PDF-1.4\n%%EOF\n")])->assertSessionHasNoErrors();
        $type = UnitType::where('name', 'SOTK Program Studi')->firstOrFail();
        $doc = $type->latestSotk;
        $this->delete('/master/jenis-unit/'.$type->id)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSoftDeleted('unit_types', ['id' => $type->id]);
        $this->assertNull(UnitType::find($type->id));
        $this->assertDatabaseHas('unit_type_sotk_documents', ['id' => $doc->id, 'unit_type_id' => $type->id]);
        Storage::disk('local')->assertExists($doc->path);
        $this->get('/master/jenis-unit')->assertDontSee('SOTK Program Studi');
        $this->get('/organisasi/jenis-unit/'.$type->id.'/sotk?download=1')->assertDownload();
        $this->assertDatabaseHas('audit_logs', ['entity' => UnitType::class, 'entity_id' => $type->id, 'action' => 'deleted']);
    }

    public function test_used_type_cannot_be_deleted_and_error_explains_the_real_dependency(): void
    {
        $type = UnitType::where('category', 'program')->firstOrFail();
        $this->delete('/master/jenis-unit/'.$type->id)->assertSessionHasErrors(['delete' => 'Jenis unit ini masih digunakan oleh 13 unit kerja. Ubah jenis unit pada unit kerja terkait terlebih dahulu.']);
        $this->assertNotSoftDeleted('unit_types', ['id' => $type->id]);
        $this->assertDatabaseMissing('audit_logs', ['entity' => UnitType::class, 'entity_id' => $type->id, 'action' => 'deleted']);
    }

    public function test_archived_type_cannot_be_assigned_to_new_or_existing_unit(): void
    {
        $type = UnitType::create(['name' => 'Jenis Arsip Uji', 'category' => 'other']);
        $this->delete('/master/jenis-unit/'.$type->id)->assertSessionHasNoErrors();
        $data = ['name' => 'Unit Uji', 'code' => 'TYPE-ARCHIVED', 'unit_type_id' => $type->id, 'active' => true];
        $this->post('/master/unit', $data)->assertSessionHasErrors('unit_type_id');
        $unit = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $this->put('/master/unit/'.$unit->id, $data)->assertSessionHasErrors('unit_type_id');
        $this->assertDatabaseMissing('units', ['code' => 'TYPE-ARCHIVED']);
    }

    public function test_unused_type_without_pdf_can_be_deleted(): void
    {
        $type = UnitType::create(['name' => 'Jenis Kosong', 'category' => 'other']);
        $this->delete('/master/jenis-unit/'.$type->id)->assertSessionHasNoErrors();
        $this->assertSoftDeleted('unit_types', ['id' => $type->id]);
    }
}
