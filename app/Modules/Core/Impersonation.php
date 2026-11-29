<?php

namespace App\Modules\Core;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Impersonation
{
    private array $globals = [];

    public function __construct(private Access $access) {}

    public function reset(): void
    {
        $this->globals = [];
    }

    private function global(User $user, string $permission): bool
    {
        return $this->globals[$user->id][$permission] ??= $this->access->global($user, $permission);
    }

    public function canAct(User $user): bool
    {
        return $user->active && $this->global($user, 'administration.manage') && $this->global($user, 'administration.impersonate');
    }

    public function canTarget(User $actor, User $target): bool
    {
        if (! $this->canAct($actor) || ! $target->active || $actor->id === $target->id) {
            return false;
        }
        foreach (Access::permissions() as $permission) {
            if ($this->global($actor, $permission)) {
                continue;
            }
            if ($this->global($target, $permission) || array_diff($this->access->allowedUnits($target, $permission), $this->access->allowedUnits($actor, $permission))) {
                return false;
            }
        }

        return true;
    }

    private function record(string $action, array $state, string $reason): void
    {
        $originalExists = User::whereKey($state['original_id'])->exists();
        AuditLog::create(['user_id' => $originalExists ? $state['original_id'] : null, 'impersonator_id' => $originalExists ? $state['original_id'] : null, 'action' => $action, 'entity' => User::class, 'entity_id' => $state['target_id'], 'before' => null, 'after' => ['original_user_id' => $state['original_id'], 'target_user_id' => $state['target_id'], 'reason' => $reason]]);
    }

    public function start(Request $r, User $target): void
    {
        abort_if($r->session()->has('impersonation'), 409, 'Kembali ke akun administrator sebelum memilih akun lain.');
        $actor = $r->user();
        abort_unless($this->canAct($actor), 403);
        if (! $this->canTarget($actor, $target)) {
            throw ValidationException::withMessages(['impersonation' => 'Akun sendiri, akun nonaktif, atau akun dengan hak akses lebih tinggi tidak dapat diimpersonasi.']);
        }
        $state = ['original_id' => $actor->id, 'target_id' => $target->id, 'started_at' => now()->toIso8601String()];
        $this->record('impersonation.started', $state, 'manual');
        Auth::logoutCurrentDevice();
        $r->session()->flush();
        Auth::login($target, false);
        $r->session()->put('impersonation', $state);
        $r->session()->regenerateToken();
    }

    public function finish(Request $r, string $reason = 'manual'): bool
    {
        $state = $r->session()->get('impersonation');
        abort_unless(is_array($state), 409, 'Tidak ada sesi impersonasi aktif.');
        $actor = User::find($state['original_id']);
        $this->record('impersonation.stopped', $state, $reason);
        Auth::logoutCurrentDevice();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        if (! $actor || ! $this->canAct($actor)) {
            return false;
        }
        Auth::login($actor, false);

        return true;
    }

    public function landing(User $user): string
    {
        foreach (['dashboard.view' => '/', 'organization.view' => '/organisasi', 'documents.view' => '/dokumen', 'integration.view' => '/integrasi'] as $permission => $url) {
            if ($this->access->can($user,$permission)) {
                return $url;
            }
        }

        return '/profil';
    }
}
