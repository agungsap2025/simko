<?php

use App\Models\User;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Integration\Connectors\SimantukuConnector;
use App\Modules\Integration\Jobs\SyncSimantuku;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Organization\Models\Unit;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;

Artisan::command('simko:sync-simantuku {--prodi=} {--dry-run}', function (SimantukuConnector $connector) {
    try {
        $result = $connector->sync($this->option('prodi'), $this->option('dry-run'));
        $this->info(json_encode($result));

        return 0;
    } catch (Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
});
Artisan::command('simko:admin {email} {--name=Administrator}', function () {
    $email = $this->argument('email');
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $this->error('Email tidak valid.');

        return 1;
    }$password = getenv('SIMKO_ADMIN_PASSWORD') ?: $this->secret('Password administrator (minimal 14 karakter)');
    if (strlen($password ?? '') < 14 || strlen($password ?? '') > 72) {
        $this->error('Password harus minimal 14 karakter dan maksimal 72 byte.');

        return 1;
    }if (User::where('email', $email)->exists()) {
        $this->error('Pengguna sudah ada; gunakan administrasi pengguna.');

        return 1;
    }DB::transaction(function () use ($email, $password) {
        $u = User::create(['name' => $this->option('name'), 'email' => $email, 'password' => Hash::make($password)]);
        Membership::create(['user_id' => $u->id, 'role_id' => Role::where('global_access', true)->whereJsonContains('permissions', '*')->firstOrFail()->id, 'unit_id' => Unit::where('code', 'FTUP')->firstOrFail()->id]);
    });
    $this->info('Administrator dibuat.');
});
Schedule::call(function () {
    if (config('simko.auto_sync') && DataSource::where('code', 'simantuku')->where('active', true)->where('scheduled', true)->where('permission_confirmed', true)->where('extraction_validated', true)->exists()) {
        SyncSimantuku::dispatch();
    }
})->dailyAt('02:00')->timezone('Asia/Jakarta')->name('simko-scheduled-sync')->withoutOverlapping();
