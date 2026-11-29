<?php

namespace App\Modules\Core;

use App\Models\User;
use App\Modules\Organization\Models\Unit;
use Illuminate\Support\Facades\DB;

class Access
{
    public static function permissions(): array
    {
        return ['dashboard.view', 'organization.view', 'organization.manage', 'documents.view', 'documents.manage', 'integration.view', 'integration.manage', 'integration.sync', 'integration.approve', 'administration.manage', 'administration.impersonate', 'audit.view'];
    }

    public function allowedUnits(User $user, string $permission): array
    {
        if (! $user->active) {
            return [];
        }
        $grants = DB::table('memberships')->join('roles', 'roles.id', '=', 'memberships.role_id')->where('user_id', $user->id)->get(['memberships.unit_id', 'roles.permissions', 'roles.global_access']);
        $ids = [];
        foreach ($grants as $g) {
            $p = json_decode($g->permissions, true);
            if (! in_array($permission, $p) && ! in_array('*', $p)) {
                continue;
            }if ($g->global_access) {
                return Unit::pluck('id')->all();
            }$ids[] = $g->unit_id;
        }
        $front = $ids;
        while ($front) {
            $front = Unit::whereIn('parent_id', $front)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $front);
        }

        return array_values(array_unique($ids));
    }

    public function can(User $user, string $permission, ?int $unit = null): bool
    {
        $ids = $this->allowedUnits($user, $permission);

        return $unit ? in_array($unit, $ids) : count($ids) > 0;
    }

    public function global(User $user, string $permission): bool
    {
        if (!$user->active) return false;
        return DB::table('memberships')->join('roles', 'roles.id', '=', 'memberships.role_id')->where('user_id', $user->id)->where('global_access', true)->get()->contains(fn ($g) => in_array($permission, json_decode($g->permissions, true)) || in_array('*', json_decode($g->permissions, true)));
    }
}
