<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\Snapshot;
use App\Modules\Integration\Models\SyncRun;
use App\Modules\Organization\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_program_dashboard_displays_grouped_cards_tables_and_only_authorized_unit_data(): void
    {
        $this->seed();
        $unit = Unit::where('code', 'FTUP-20201')->firstOrFail();
        $other = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $user = User::factory()->create(['active' => true]);
        $role = Role::create(['name' => 'Dashboard Fixture', 'permissions' => ['dashboard.view'], 'global_access' => false]);
        Membership::create(['user_id' => $user->id, 'role_id' => $role->id, 'unit_id' => $unit->id]);
        $source = DataSource::where('code', 'simantuku')->firstOrFail();
        $run = SyncRun::create(['data_source_id' => $source->id, 'status' => 'success', 'started_at' => now()]);
        $base = ['unit_id' => $unit->id, 'data_source_id' => $source->id, 'sync_run_id' => $run->id, 'source_url' => 'https://example.test/aggregate', 'measure' => 'orang', 'validation_status' => 'pending', 'fetched_at' => now()];
        foreach ([['graduates', '2024', '5', $unit->id], ['graduates', '2025', '0', $unit->id], ['new_students', '2024/2025', '8', $unit->id], ['new_students', '2025/2026', null, $unit->id], ['active_students', 'periode sumber tidak dinyatakan', '553', $unit->id], ['iku_1', 'Konteks TS 2026; periode indikator perlu verifikasi', '19', $unit->id], ['graduates', '2025', '999', $other->id]] as $i => [$indicator,$period,$value,$id]) {
            Snapshot::create(array_replace($base, ['unit_id' => $id, 'indicator' => $indicator, 'period' => $period, 'value' => $value, 'fingerprint' => hash('sha256', 'card-fixture-'.$i)]));
        }
        $this->actingAs($user)->get('/?unit='.$unit->id)->assertOk()->assertSee('Indikator & Tren', false)->assertSee('data-indicator="graduates"', false)->assertSee('data-indicator="new_students"', false)->assertSee('data-chart-type="line"', false)->assertSee('Tabel data')->assertDontSee('Belum disahkan')->assertSee('SIMANTUKU')->assertDontSee('999')->assertViewHas('indicatorCards', fn ($cards) => $cards->count() === 4);
        $response = $this->get('/?unit='.$unit->id);
        $response->assertDontSee('periode indikator perlu verifikasi')->assertDontSee('Periode sumber perlu diverifikasi')->assertDontSee('periode sumber tidak dinyatakan')->assertSee('Periode 2026')->assertDontSee('Konteks TS')->assertDontSee('Periode:')->assertDontSee('Periode —')->assertSee('<h1>Dashboard '.$unit->name.'</h1>', false)->assertSee('<h2>'.$unit->name.'</h2>', false);
        preg_match('/<article class="indicator-card" data-indicator="active_students".*?<\/article>/s', $response->getContent(), $unknown);
        $this->assertNotEmpty($unknown);
        $this->assertStringNotContainsString('indicator-period', $unknown[0]);
        $this->assertStringNotContainsString('<th>Periode</th>', $unknown[0]);
        preg_match_all('/<article class="indicator-card".*?<\/article>/s', $response->getContent(), $matches);
        $this->assertCount(4, $matches[0]);
        foreach ($matches[0] as $card) {
            foreach (['<th>Validasi</th>', '<th>Pembaruan</th>', '<th>Sumber</th>', 'Diperbarui', 'Belum disahkan', 'https://example.test/aggregate'] as $hidden) {
                $this->assertStringNotContainsString($hidden, $card);
            }
        }
        $this->assertDatabaseHas('snapshots', ['unit_id' => $unit->id, 'indicator' => 'iku_1', 'period' => 'Konteks TS 2026; periode indikator perlu verifikasi', 'validation_status' => 'pending']);
        $this->get('/?unit='.$other->id)->assertForbidden();
    }

    public function test_dashboard_empty_state_does_not_invent_indicator_values(): void
    {
        $this->seed();
        $unit = Unit::where('code', 'FTUP-20201')->firstOrFail();
        $user = User::factory()->create(['active' => true]);
        $role = Role::create(['name' => 'Empty Dashboard Fixture', 'permissions' => ['dashboard.view'], 'global_access' => false]);
        Membership::create(['user_id' => $user->id, 'role_id' => $role->id, 'unit_id' => $unit->id]);
        $this->actingAs($user)->get('/?unit='.$unit->id)->assertOk()->assertSee('Data belum tersedia')->assertViewHas('indicatorCards', fn ($cards) => $cards->isEmpty());
    }
}
