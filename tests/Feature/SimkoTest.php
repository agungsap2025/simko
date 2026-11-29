<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Access;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Core\ResourceCatalog;
use App\Modules\Integration\Connectors\SimantukuConnector;
use App\Modules\Integration\Connectors\SimantukuParser;
use App\Modules\Integration\Jobs\SyncSimantuku;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\Snapshot;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use App\Modules\Organization\OrganizationService;
use App\Modules\QualityDocument\Models\DocumentCategory;
use App\Modules\QualityDocument\Models\DocumentVersion;
use App\Modules\QualityDocument\Models\QualityDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SimkoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['simko.request_delay_ms' => 0]);
    }

    private function user(bool $admin = true, ?int $unit = null, array $permissions = []): User
    {
        $u = User::factory()->create(['active' => true]);
        $role = $admin ? Role::where('global_access', true)->first() : Role::create(['name' => 'Test '.$u->id, 'permissions' => $permissions, 'global_access' => false]);
        Membership::create(['user_id' => $u->id, 'role_id' => $role->id, 'unit_id' => $unit ?? Unit::where('code', 'FTUP')->first()->id]);

        return $u;
    }

    private function fakeSource(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*/robots.txt' => Http::response("User-agent: *\nDisallow:\n"), '*/daftar-prodi' => Http::response(file_get_contents(base_path('tests/Fixtures/programs.html'))), '*/prodi/s1/55201' => Http::response(file_get_contents(base_path('tests/Fixtures/informatika.html')))]);
    }

    public function test_seed_is_idempotent_with_thirteen_separate_programs(): void
    {
        $this->seed();
        $this->assertDatabaseCount('units', 16);
        $this->assertDatabaseCount('external_identifiers', 13);
        $this->assertDatabaseHas('units', ['name' => 'D3 Teknik Mesin']);
        $this->assertDatabaseHas('units', ['name' => 'D3 Teknik Elektronika']);
        $this->assertDatabaseMissing('units', ['name' => 'D3 Teknik Mekatronika']);
    }

    public function test_login_logout_and_profile(): void
    {
        $u = $this->user();
        $u->update(['password' => 'a-long-test-password']);
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['email' => $u->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $u->email, 'password' => 'a-long-test-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($u);
        $this->get('/profil')->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_login_or_continue_session(): void
    {
        $u = $this->user();
        $u->update(['active' => false]);
        $this->actingAs($u)->get('/')->assertRedirect('/login');
    }

    public function test_unit_access_isolated_and_descendants_included(): void
    {
        $unit = Unit::where('code', 'FTUP-55201')->first();
        $u = $this->user(false, $unit->id, ['dashboard.view', 'organization.view', 'organization.manage']);
        $access = app(Access::class);
        $this->assertSame([$unit->id], $access->allowedUnits($u, 'dashboard.view'));
        $this->actingAs($u)->get('/?unit='.Unit::where('code', 'FTUP-23201')->first()->id)->assertForbidden();
        $this->get('/master/pengguna')->assertForbidden();
        $this->put('/master/unit/'.Unit::where('code', 'FTUP')->first()->id, [])->assertForbidden();
        $this->get('/?unit='.$unit->id)->assertOk();
    }

    public function test_parent_role_sees_children(): void
    {
        $d = Unit::where('code', 'DRIPL')->first();
        $u = $this->user(false, $d->id, ['dashboard.view']);
        $this->assertCount(6, app(Access::class)->allowedUnits($u, 'dashboard.view'));
    }

    public function test_organization_crud_and_audit(): void
    {
        $this->actingAs($this->user());
        $type = UnitType::first();
        $this->post('/master/unit', ['name' => 'Unit Uji', 'code' => 'TEST', 'unit_type_id' => $type->id, 'parent_id' => Unit::where('code', 'FTUP')->first()->id, 'active' => 1])->assertRedirect();
        $unit = Unit::where('code', 'TEST')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['entity_id' => $unit->id, 'action' => 'created']);
        $this->delete('/master/unit/'.$unit->id)->assertRedirect();
        $this->assertDatabaseMissing('units', ['code' => 'TEST']);
    }

    public function test_circular_hierarchy_is_rejected(): void
    {
        $root = Unit::where('code', 'FTUP')->first();
        $child = Unit::where('code', 'FTUP-55201')->first();
        $this->expectException(ValidationException::class);
        app(OrganizationService::class)->save(['parent_id' => $child->id], $root);
    }

    public function test_related_unit_cannot_be_deleted(): void
    {
        $this->actingAs($this->user())->delete('/master/unit/'.Unit::where('code', 'FTUP')->first()->id)->assertSessionHasErrors();
        $this->assertDatabaseCount('units', 16);
    }

    public function test_parser_validates_identity_and_zero_is_not_null(): void
    {
        $p = new SimantukuParser;
        $list = $p->programs(file_get_contents(base_path('tests/Fixtures/programs.html')));
        $this->assertArrayHasKey(55201, $list);
        $rows = $p->detail(file_get_contents(base_path('tests/Fixtures/informatika.html')), '55201');
        $this->assertCount(11, $rows);
        $this->assertSame('0', $rows[10]['value']);
        $this->expectException(\RuntimeException::class);
        $p->detail('<h1>Login</h1>', '55201');
    }

    public function test_sync_repeat_dry_run_and_historical_snapshot(): void
    {
        $this->fakeSource();
        $connector = app(SimantukuConnector::class);
        $connector->sync('55201', true);
        $this->assertDatabaseCount('snapshots', 0);
        $connector->sync('55201');
        $this->assertDatabaseCount('snapshots', 12);
        $snapshot = Snapshot::first();
        $snapshot->update(['approved_at' => now(), 'validation_status' => 'approved']);
        $connector->sync('55201');
        $this->assertDatabaseCount('snapshots', 12);
        $this->assertDatabaseCount('sync_runs', 2);
        $this->assertNotNull($snapshot->fresh()->approved_at);
        $this->expectException(\LogicException::class);
        $snapshot->update(['value' => '999']);
    }

    public function test_failed_sync_retains_last_data_and_records_failure(): void
    {
        $this->fakeSource();
        $connector = app(SimantukuConnector::class);
        $connector->sync('55201');
        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 503)]);
        try {
            $connector->sync('55201');
            $this->fail('Must fail');
        } catch (RequestException $e) {
        }$this->assertDatabaseCount('snapshots', 12);
        $this->assertDatabaseHas('sync_runs', ['status' => 'failed']);
    }

    public function test_robots_restriction_prevents_extraction(): void
    {
        Http::fake(['*' => Http::response("User-agent: *\nDisallow: /\n")]);
        $this->expectException(\RuntimeException::class);
        app(SimantukuConnector::class)->sync('55201');
    }

    public function test_all_management_pages_and_dashboard_render(): void
    {
        $this->actingAs($this->user());
        foreach (['/', '/organisasi', '/dokumen', '/integrasi', '/penugasan', '/audit'] as $url) {
            $this->get($url)->assertOk();
        }foreach (array_keys(ResourceCatalog::all()) as $key) {
            $this->get('/master/'.$key)->assertOk();
        }
    }

    public function test_manual_sync_requires_permission_and_queues_job(): void
    {
        Queue::fake();
        $unit = Unit::where('code', 'FTUP-55201')->first();
        $this->actingAs($this->user(false, $unit->id, ['integration.view']))->post('/integrasi/sinkronisasi')->assertForbidden();
        $this->actingAs($this->user())->post('/integrasi/sinkronisasi')->assertRedirect();
        Queue::assertPushed(SyncSimantuku::class);
    }

    public function test_document_version_history_and_download_isolation(): void
    {
        Storage::fake('local');
        $unit = Unit::where('code', 'FTUP-55201')->first();
        $other = Unit::where('code', 'FTUP-23201')->first();
        $this->actingAs($this->user());
        $data = ['unit_id' => $unit->id, 'document_category_id' => DocumentCategory::first()->id, 'number' => 'SOP-01', 'name' => 'SOP Uji', 'version' => '1.0', 'revision' => 0, 'status' => 'draft', 'file' => UploadedFile::fake()->create('sop.pdf', 10, 'application/pdf')];
        $this->post('/dokumen', $data)->assertRedirect();
        $doc = QualityDocument::firstOrFail();
        $this->post('/dokumen/'.$doc->id.'/versi', ['version' => '1.1', 'revision' => 0, 'status' => 'draft', 'source_url' => 'https://example.com/sop.pdf'])->assertRedirect();
        $this->assertDatabaseCount('document_versions', 2);
        $v = DocumentVersion::whereNotNull('path')->firstOrFail();
        $this->get('/dokumen/versi/'.$v->id.'/unduh')->assertOk();
        $this->actingAs($this->user(false, $other->id, ['documents.view']))->get('/dokumen/versi/'.$v->id.'/unduh')->assertForbidden();
    }

    public function test_mapping_uniqueness_and_scoped_export(): void
    {
        $this->fakeSource();
        app(SimantukuConnector::class)->sync('55201');
        $other = Unit::where('code', 'FTUP-23201')->first();
        $this->actingAs($this->user(false, $other->id, ['integration.view']))->get('/integrasi/export')->assertOk()->assertStreamedContent("Sumber,URL,Unit,Indikator,Nilai,Satuan,Periode,Diambil,Validasi\n");
        $this->actingAs($this->user())->post('/master/pemetaan', ['unit_id' => $other->id, 'data_source_id' => DataSource::where('code', 'simantuku')->firstOrFail()->id, 'external_id' => '55201'])->assertSessionHasErrors('external_id');
    }
}
