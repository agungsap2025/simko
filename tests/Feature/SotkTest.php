<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use App\Modules\Organization\Models\UnitTypeSotkDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SotkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function actor(bool $global = true, ?Unit $unit = null, array $permissions = ['*']): User
    {
        $u = User::factory()->create(['active' => true]);
        $role = Role::create(['name' => 'SOTK Test '.$u->id, 'global_access' => $global, 'permissions' => $permissions]);
        Membership::create(['user_id' => $u->id, 'role_id' => $role->id, 'unit_id' => ($unit ?? Unit::where('code', 'FTUP')->firstOrFail())->id]);

        return $u;
    }

    private function pdf(string $name = 'sotk.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    }

    private function upload(UnitType $type): UnitTypeSotkDocument
    {
        $this->put('/master/jenis-unit/'.$type->id, ['_modal' => 'edit-jenis-unit-'.$type->id, 'name' => $type->name, 'category' => $type->category, 'sotk_file' => $this->pdf()])->assertRedirect('/master/jenis-unit')->assertSessionHasNoErrors();

        return $type->sotkDocuments()->latest('id')->firstOrFail();
    }

    public function test_pdf_upload_and_view_download_are_available_to_matching_units(): void
    {
        $this->actingAs($this->actor());
        $unit = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $doc = $this->upload($unit->type);
        Storage::disk('local')->assertExists($doc->path);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($doc->path)), $doc->sha256);
        $this->get('/master/jenis-unit')->assertOk()->assertSee('Lihat SOTK');
        $this->get('/master/unit')->assertOk()->assertSee('/organisasi/unit/'.$unit->id.'/sotk', false);
        $this->get('/?unit='.$unit->id)->assertOk()->assertSee('Dokumen SOTK')->assertSee('Riwayat unggahan SOTK');
        $this->get('/organisasi/unit/'.$unit->id.'/sotk')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline; filename=SOTK-program-studi-'.$doc->id.'.pdf');
        $this->get('/organisasi/unit/'.$unit->id.'/sotk?download=1')->assertOk()->assertDownload('SOTK-program-studi-'.$doc->id.'.pdf');
        $this->assertDatabaseHas('audit_logs', ['action' => 'sotk.uploaded', 'entity_id' => $doc->id]);
    }

    public function test_replacement_preserves_old_pdf_and_all_matching_units_inherit_latest(): void
    {
        $this->actingAs($this->actor());
        $type = UnitType::where('category', 'program')->firstOrFail();
        $first = $this->upload($type);
        $second = $this->upload($type);
        $this->assertDatabaseCount('unit_type_sotk_documents', 2);
        $this->assertNotSame($first->path, $second->path);
        Storage::disk('local')->assertExists($first->path);
        Storage::disk('local')->assertExists($second->path);
        foreach (['FTUP-55201', 'FTUP-23201'] as $code) {
            $unit = Unit::where('code', $code)->firstOrFail();
            $this->assertSame($second->id, $unit->type->latestSotk->id);
            $this->get('/organisasi/unit/'.$unit->id.'/sotk/'.$first->id.'?download=1')->assertDownload();
        }
        $this->put('/master/jenis-unit/'.$type->id, ['name' => $type->name, 'category' => $type->category])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('unit_type_sotk_documents', 2);
    }

    public function test_non_pdf_and_oversized_upload_are_rejected(): void
    {
        $this->actingAs($this->actor());
        $type = UnitType::firstOrFail();
        $base = ['name' => $type->name, 'category' => $type->category];
        $this->put('/master/jenis-unit/'.$type->id, $base + ['sotk_file' => UploadedFile::fake()->createWithContent('bad.pdf', 'This is not a PDF')])->assertSessionHasErrors('sotk_file');
        $this->put('/master/jenis-unit/'.$type->id, $base + ['sotk_file' => UploadedFile::fake()->create('oversized.pdf', 20481, 'application/pdf')])->assertSessionHasErrors('sotk_file');
        $this->assertDatabaseCount('unit_type_sotk_documents', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('organization/sotk'));
    }

    public function test_scoped_users_can_read_their_unit_but_not_other_units_or_master_type(): void
    {
        $this->actingAs($this->actor());
        $mine = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $other = Unit::where('code', 'FTUP-23201')->firstOrFail();
        $this->upload($mine->type);
        $this->actingAs($this->actor(false, $mine, ['organization.view']));
        $this->get('/organisasi/unit/'.$mine->id.'/sotk')->assertOk();
        $this->get('/organisasi/unit/'.$other->id.'/sotk')->assertForbidden();
        $this->get('/organisasi/jenis-unit/'.$mine->unit_type_id.'/sotk')->assertForbidden();
        $this->put('/master/jenis-unit/'.$mine->unit_type_id, ['name' => 'Invalid', 'category' => 'program', 'sotk_file' => $this->pdf()])->assertForbidden();
    }

    public function test_other_type_version_cannot_be_requested_through_an_authorized_unit(): void
    {
        $this->actingAs($this->actor());
        $faculty = UnitType::where('category', 'faculty')->firstOrFail();
        $doc = $this->upload($faculty);
        $program = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $this->get('/organisasi/unit/'.$program->id.'/sotk/'.$doc->id)->assertNotFound();
    }

    public function test_type_can_be_created_with_pdf_and_empty_type_has_no_file(): void
    {
        $this->actingAs($this->actor());
        $this->post('/master/jenis-unit', ['name' => 'Jenis SOTK Uji', 'category' => 'other', 'sotk_file' => $this->pdf()])->assertSessionHasNoErrors();
        $type = UnitType::where('name', 'Jenis SOTK Uji')->firstOrFail();
        $this->assertNotNull($type->latestSotk);
        $this->get('/organisasi/jenis-unit/'.$type->id.'/sotk')->assertOk();
        $this->get('/organisasi/unit/'.Unit::where('code', 'FTUP')->firstOrFail()->id.'/sotk')->assertNotFound();
    }

    public function test_guest_cannot_access_uploaded_pdf(): void
    {
        $this->get('/organisasi/unit/1/sotk')->assertRedirect('/login');
    }
}
