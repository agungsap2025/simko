<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Organization\Models\Appointment;
use App\Modules\Organization\Models\Position;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->actingAs($this->actor());
    }

    private function actor(bool $global = true, ?Unit $unit = null, array $permissions = ['*']): User
    {
        $user = User::factory()->create(['active' => true]);
        $role = Role::create(['name' => 'Jabatan Uji '.$user->id, 'permissions' => $permissions, 'global_access' => $global]);
        Membership::create(['user_id' => $user->id, 'role_id' => $role->id, 'unit_id' => ($unit ?? Unit::where('code', 'FTUP')->firstOrFail())->id]);

        return $user;
    }

    private function position(): Position
    {
        $type = UnitType::where('category', 'department')->firstOrFail();
        $this->post('/master/jabatan', ['name' => 'Kepala Departemen Uji', 'unit_type_id' => $type->id, 'description' => 'Fixture pengujian jabatan', 'sotk_file' => UploadedFile::fake()->createWithContent('sotk-jabatan.pdf', "%PDF-1.4\n%%EOF\n")])->assertSessionHasNoErrors();

        return Position::where('name', 'Kepala Departemen Uji')->firstOrFail();
    }

    private function placement(Position $position, Unit $unit): array
    {
        return ['position_id' => $position->id, 'unit_id' => $unit->id, 'person_name' => 'Pejabat Fixture Uji', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31'];
    }

    public function test_position_creation_type_pdf_and_profile_links(): void
    {
        $position = $this->position();
        $this->assertSame(UnitType::where('category', 'department')->firstOrFail()->id, $position->unit_type_id);
        Storage::disk('local')->assertExists($position->latestSotk->path);
        $this->get('/master/jabatan')->assertOk()->assertSee('Departemen')->assertSee('/organisasi/jabatan/'.$position->id.'/sotk', false);
        $unit = Unit::where('code', 'DRIPL')->firstOrFail();
        $this->get('/?unit='.$unit->id)->assertOk()->assertSee('Kepala Departemen Uji')->assertSee('/organisasi/unit/'.$unit->id.'/jabatan/'.$position->id.'/sotk', false);
        $this->get('/organisasi/jabatan/'.$position->id.'/sotk')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/organisasi/jabatan/'.$position->id.'/sotk?download=1')->assertDownload();
    }

    public function test_placement_requires_matching_unit_type_and_updates_do_not_bypass_it(): void
    {
        $position = $this->position();
        $department = Unit::where('code', 'DRIPL')->firstOrFail();
        $program = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $this->post('/master/pejabat', $this->placement($position, $program))->assertSessionHasErrors('position_id');
        $this->assertDatabaseCount('appointments', 0);
        $this->post('/master/pejabat', $this->placement($position, $department))->assertSessionHasNoErrors();
        $row = Appointment::firstOrFail();
        $this->put('/master/pejabat/'.$row->id, $this->placement($position, $program))->assertSessionHasErrors('position_id');
        $this->assertSame($department->id, $row->fresh()->unit_id);
        $this->get('/master/pejabat')->assertOk()->assertSee('positionTypes', false)->assertSee('compatible(', false);
    }

    public function test_position_type_and_unit_type_changes_cannot_invalidate_existing_appointments(): void
    {
        $position = $this->position();
        $department = Unit::where('code', 'DRIPL')->firstOrFail();
        $this->post('/master/pejabat', $this->placement($position, $department))->assertSessionHasNoErrors();
        $programType = UnitType::where('category', 'program')->firstOrFail();
        $this->put('/master/jabatan/'.$position->id, ['name' => $position->name, 'unit_type_id' => $programType->id])->assertSessionHasErrors('unit_type_id');
        $this->put('/master/unit/'.$department->id, ['name' => $department->name, 'code' => $department->code, 'parent_id' => $department->parent_id, 'unit_type_id' => $programType->id, 'active' => true])->assertSessionHasErrors('unit_type_id');
        $this->delete('/master/jabatan/'.$position->id)->assertSessionHasErrors('delete');
        $this->assertNotSoftDeleted('positions', ['id' => $position->id]);
    }

    public function test_reupload_preserves_pdf_history_and_unused_position_can_be_archived(): void
    {
        $position = $this->position();
        $old = $position->latestSotk;
        $this->put('/master/jabatan/'.$position->id, ['name' => $position->name, 'unit_type_id' => $position->unit_type_id, 'sotk_file' => UploadedFile::fake()->createWithContent('revisi.pdf', "%PDF-1.4\n%%EOF\n")])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('position_sotk_documents', 2);
        Storage::disk('local')->assertExists($old->path);
        $this->delete('/master/jabatan/'.$position->id)->assertSessionHasNoErrors();
        $this->assertSoftDeleted('positions', ['id' => $position->id]);
        $this->get('/organisasi/jabatan/'.$position->id.'/sotk/'.$old->id.'?download=1')->assertDownload();
    }

    public function test_scoped_pdf_access_cannot_cross_units_or_types(): void
    {
        $position = $this->position();
        $mine = Unit::where('code', 'DRIPL')->firstOrFail();
        $other = Unit::where('code', 'DRSTI')->firstOrFail();
        $this->actingAs($this->actor(false, $mine, ['organization.view']));
        $this->get('/organisasi/unit/'.$mine->id.'/jabatan/'.$position->id.'/sotk')->assertOk();
        $this->get('/organisasi/unit/'.$other->id.'/jabatan/'.$position->id.'/sotk')->assertForbidden();
        $this->get('/organisasi/jabatan/'.$position->id.'/sotk')->assertForbidden();
        $program = Unit::where('code', 'FTUP-23201')->firstOrFail();
        $this->get('/organisasi/unit/'.$program->id.'/jabatan/'.$position->id.'/sotk')->assertNotFound();
    }

    public function test_position_pdf_validation_and_unique_names_per_type(): void
    {
        $position = $this->position();
        $this->post('/master/jabatan', ['name' => $position->name, 'unit_type_id' => $position->unit_type_id])->assertSessionHasErrors('name');
        $this->post('/master/jabatan', ['name' => $position->name, 'unit_type_id' => UnitType::where('category', 'faculty')->firstOrFail()->id])->assertSessionHasNoErrors();
        $this->post('/master/jabatan', ['name' => 'Berkas Tidak Valid', 'unit_type_id' => $position->unit_type_id, 'sotk_file' => UploadedFile::fake()->createWithContent('bad.pdf', 'not a pdf')])->assertSessionHasErrors('sotk_file');
        $this->assertDatabaseMissing('positions', ['name' => 'Berkas Tidak Valid']);
    }

    public function test_legacy_unmapped_positions_are_preserved_but_cannot_be_newly_assigned(): void
    {
        $position = Position::create(['name' => 'Jabatan Lama Uji']);
        $this->get('/master/jabatan')->assertOk()->assertSee('Jabatan Lama Uji');
        $this->post('/master/pejabat', $this->placement($position, Unit::where('code', 'DRIPL')->firstOrFail()))->assertSessionHasErrors('position_id');
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'unit_type_id' => null]);
    }

    public function test_type_with_active_positions_cannot_be_archived(): void
    {
        $type = UnitType::create(['name' => 'Jenis Khusus Jabatan Uji', 'category' => 'other']);
        Position::create(['name' => 'Jabatan Terkait Uji', 'unit_type_id' => $type->id]);
        $this->delete('/master/jenis-unit/'.$type->id)->assertSessionHasErrors('delete');
        $this->assertNotSoftDeleted('unit_types',['id' => $type->id]);
    }
}
