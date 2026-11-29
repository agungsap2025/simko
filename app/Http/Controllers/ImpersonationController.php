<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Impersonation;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    public function start(Request $r, int $user, Impersonation $service)
    {
        abort_if($r->session()->has('impersonation'), 409, 'Kembali ke akun administrator sebelum memilih akun lain.');
        abort_unless($service->canAct($r->user()), 403);
        $target = User::findOrFail($user);
        $service->start($r, $target);

        return redirect($service->landing($target))->with('status', 'Anda sekarang masuk sebagai '.$target->name.'.');
    }

    public function stop(Request $r, Impersonation $service)
    {
        return $service->finish($r) ? redirect('/master/pengguna')->with('status', 'Anda telah kembali ke akun administrator.') : redirect('/login');
    }
}
