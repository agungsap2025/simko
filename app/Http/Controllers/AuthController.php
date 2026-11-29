<?php

namespace App\Http\Controllers;

use App\Modules\Core\Audit;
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
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    public function profile()
    {
        return view('auth.profile');
    }

    public function updateProfile(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:255', 'email' => 'required|email|max:255|unique:users,email,'.$r->user()->id, 'current_password' => 'required|current_password', 'password' => 'nullable|confirmed|min:14|max:128']);
        unset($data['current_password']);
        if (empty($data['password'])) {
            unset($data['password']);
        }$u = $r->user();
        $before = $u->toArray();
        $u->update($data);
        Audit::record('profile.updated', $u, $before);

        return back()->with('status', 'Profil diperbarui.');
    }
}
