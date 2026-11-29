<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Modules\Core\Impersonation;
use Closure;

class EnsureImpersonation
{
    public function handle($r, Closure $next)
    {
        $service = app(Impersonation::class);
        $service->reset();
        if (! $r->hasSession() || ! $r->session()->has('impersonation')) {
            return $next($r);
        }
        $state = $r->session()->get('impersonation');
        $actor = User::find($state['original_id']);
        $target = User::find($state['target_id']);
        if (! $actor || ! $service->canAct($actor)) {
            $service->finish($r, 'original_access_revoked');

            return redirect('/login')->withErrors(['impersonation' => 'Sesi impersonasi berakhir karena akses administrator sudah tidak berlaku.']);
        }
        if (! $target || ! $target->active || $r->user()?->id !== $target->id || ! $service->canTarget($actor, $target)) {
            $service->finish($r, 'target_access_changed');

            return redirect('/master/pengguna')->with('status', 'Sesi impersonasi berakhir karena akun atau hak akses pengguna berubah.');
        }
        if (! in_array($r->method(), ['GET', 'HEAD']) && $r->is('profil', 'master/pengguna*', 'master/role*', 'penugasan*')) {
            return redirect('/profil')->withErrors(['impersonation' => 'Perubahan akun, password, role, dan penugasan akses dibatasi selama impersonasi. Kembali ke akun administrator terlebih dahulu.']);
        }
        $response = $next($r);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
