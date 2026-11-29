<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Organization\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ImpersonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(bool $global = true, array $permissions = ['*']): User
    {
        $u = User::factory()->create(['active' => true, 'remember_token' => 'fixture-token-'.$this->getNameForFixture()]);
        $role = Role::create(['name' => 'Impersonasi Fixture '.$u->id, 'permissions' => $permissions, 'global_access' => $global]);
        Membership::create(['user_id' => $u->id, 'role_id' => $role->id, 'unit_id' => Unit::where('code', $global ? 'FTUP' : 'FTUP-55201')->firstOrFail()->id]);

        return $u;
    }

    private function getNameForFixture(): string
    {
        return bin2hex(random_bytes(8));
    }

    private function target(): User
    {
        return $this->user(false, ['dashboard.view', 'organization.view', 'organization.manage']);
    }

    public function test_start_and_stop_rotate_session_identity_preserve_passwords_and_record_audit(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $oldPassword = $target->password;
        $oldToken = $target->remember_token;
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time(), '_token' => 'old-token'])->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertRedirect('/')->assertSessionHas('impersonation.original_id', $admin->id)->assertSessionHas('impersonation.target_id', $target->id)->assertSessionMissing('auth.password_confirmed_at');
        $this->assertAuthenticatedAs($target);
        $this->assertNotSame('old-token', session()->token());
        $this->get('/')->assertOk()->assertSee('Mode impersonasi aktif')->assertSee('Kembali ke Administrator');
        $this->post('/impersonasi/kembali')->assertRedirect('/master/pengguna')->assertSessionMissing('impersonation');
        $this->assertAuthenticatedAs($admin);
        $this->assertSame($oldPassword, $target->fresh()->password);
        $this->assertSame($oldToken, $target->fresh()->remember_token);
        foreach (['impersonation.started', 'impersonation.stopped'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'user_id' => $admin->id, 'impersonator_id' => $admin->id, 'entity_id' => $target->id]);
        }
    }

    public function test_explicit_global_impersonation_permission_is_required(): void
    {
        $target = $this->target();
        $admin = $this->user(true, ['administration.manage']);
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertForbidden()->assertSessionMissing('impersonation');
        $this->assertAuthenticatedAs($admin);
        $scoped = $this->user(false, ['administration.manage', 'administration.impersonate']);
        $this->actingAs($scoped)->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertForbidden();
    }

    public function test_self_inactive_and_higher_privileged_targets_are_rejected(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->post('/pengguna/'.$admin->id.'/masuk-sebagai')->assertSessionHasErrors('impersonation');
        $target = $this->target();
        $target->update(['active' => false]);
        $this->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertSessionHasErrors('impersonation');
        $limited = $this->user(true, ['administration.manage', 'administration.impersonate', 'dashboard.view']);
        $this->actingAs($limited)->post('/pengguna/'.$admin->id.'/masuk-sebagai')->assertSessionHasErrors('impersonation');
        $this->assertAuthenticatedAs($limited);
    }

    public function test_target_scope_applies_and_nested_impersonation_is_blocked(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $another = $this->user();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $otherUnit = Unit::where('code', 'FTUP-23201')->firstOrFail();
        $this->get('/?unit='.$otherUnit->id)->assertForbidden();
        $this->get('/master/pengguna')->assertForbidden();
        $this->post('/pengguna/'.$another->id.'/masuk-sebagai')->assertConflict();
        $this->assertAuthenticatedAs($target);
        $this->assertSame($admin->id, session('impersonation.original_id'));
    }

    public function test_account_password_roles_and_grants_cannot_change_while_impersonating(): void
    {
        $admin = $this->user();
        $target = $this->user();
        $before = $target->password;
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        foreach ([['PUT', '/profil'], ['PUT', '/master/pengguna/'.$target->id], ['POST', '/master/role'], ['POST', '/penugasan']] as [$method,$url]) {
            $this->call($method, $url, ['password' => 'Fixture-Password-Not-Applied-42'])->assertRedirect('/profil')->assertSessionHasErrors('impersonation');
        }$this->assertSame($before, $target->fresh()->password);
        $this->get('/profil')->assertOk()->assertDontSee('name="current_password"', false);
    }

    public function test_target_without_roles_gets_profile_and_can_return(): void
    {
        $admin = $this->user();
        $target = User::factory()->create(['active' => true]);
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertRedirect('/profil');
        $this->get('/profil')->assertOk()->assertSee('Kembali ke Administrator');
        $this->post('/impersonasi/kembali')->assertRedirect('/master/pengguna');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_disabling_target_ends_impersonation_and_restores_original(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $target->update(['active' => false]);
        $this->get('/profil')->assertRedirect('/master/pengguna')->assertSessionMissing('impersonation');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_revoking_original_permission_ends_session_without_restoring_access(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $roleId = Membership::where('user_id', $admin->id)->firstOrFail()->role_id;
        Role::findOrFail($roleId)->update(['permissions' => ['administration.manage']]);
        $this->get('/profil')->assertRedirect('/login')->assertSessionMissing('impersonation');
        $this->assertGuest();
    }

    public function test_deleting_original_does_not_leave_a_stuck_impersonation_session(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $admin->delete();
        $this->get('/profil')->assertRedirect('/login')->assertSessionMissing('impersonation');
        $this->assertGuest();
    }

    public function test_target_privilege_expansion_restores_original_administrator(): void
    {
        $admin = $this->user(true, ['administration.manage', 'administration.impersonate', 'dashboard.view']);
        $target = $this->user(false, ['dashboard.view']);
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertSessionHas('impersonation');
        $roleId = Membership::where('user_id', $target->id)->firstOrFail()->role_id;
        Role::findOrFail($roleId)->update(['permissions' => ['*'], 'global_access' => true]);
        $this->get('/profil')->assertRedirect('/master/pengguna');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_data_changes_audit_effective_user_and_original_administrator(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $unit = Unit::where('code', 'FTUP-55201')->firstOrFail();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $this->put('/master/unit/'.$unit->id, ['name' => 'Unit Fixture Saat Impersonasi', 'code' => $unit->code, 'unit_type_id' => $unit->unit_type_id, 'parent_id' => $unit->parent_id, 'active' => true])->assertRedirect('/master/unit')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('audit_logs', ['entity' => Unit::class, 'entity_id' => $unit->id, 'action' => 'updated', 'user_id' => $target->id, 'impersonator_id' => $admin->id]);
    }

    public function test_logout_returns_to_original_and_post_only_endpoints_are_protected(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->get('/pengguna/'.$target->id.'/masuk-sebagai')->assertStatus(405);
        $this->post('/pengguna/'.$target->id.'/masuk-sebagai')->assertRedirect('/login');
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $this->post('/logout')->assertRedirect('/master/pengguna')->assertSessionMissing('impersonation');
        $this->assertAuthenticatedAs($admin);
        $this->post('/impersonasi/kembali')->assertConflict();
    }

    public function test_user_list_shows_per_account_buttons(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->actingAs($admin)->get('/master/pengguna')->assertOk()->assertSee('Masuk sebagai')->assertSee('/pengguna/'.$target->id.'/masuk-sebagai', false);
    }

    public function test_missing_target_identity_restores_original_before_auth_redirect(): void
    {
        $admin = $this->user();
        $target = $this->target();
        $this->actingAs($admin)->post('/pengguna/'.$target->id.'/masuk-sebagai');
        $target->delete();
        Auth::logoutCurrentDevice();
        $this->get('/profil')->assertRedirect('/master/pengguna')->assertSessionMissing('impersonation');
        $this->assertAuthenticatedAs($admin);
    }
}
