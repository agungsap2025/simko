<?php

namespace App\Http\Controllers;

use App\Modules\Core\Audit;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.hash('sha256', strtolower($data['email']).'|'.$r->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba kembali dalam satu menit.']);
        }if (! Auth::attempt($data + ['active' => true])) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau password tidak sesuai.']);
        }RateLimiter::clear($key);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        if($r->session()->has('impersonation'))return app(ImpersonationController::class)->stop($r,app(\App\Modules\Core\Impersonation::class));
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    public function profile()
    {
        return view('auth.profile');
    }

    public function updateProfile(UpdateProfileRequest $r)
    {
        $data = $r->validated();
        $passwordChanged = ! empty($data['password']);
        unset($data['current_password'], $data['password_confirmation']);
        if (! $passwordChanged) unset($data['password']);
        $u = $r->user();
        DB::transaction(function () use ($u, $data, $passwordChanged) {
            $before = $u->toArray();
            $u->fill($data);
            if ($passwordChanged) $u->remember_token = Str::random(60);
            $u->save();
            Audit::record($passwordChanged ? 'profile.password.changed' : 'profile.updated', $u, $before);
        });
        $r->session()->regenerate();
        return back()->with('status', $passwordChanged
            ? 'Password berhasil diubah. Gunakan password baru saat login berikutnya.'
            : 'Profil berhasil diperbarui.');
    }
}
