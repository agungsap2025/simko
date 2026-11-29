<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Access;
use App\Modules\Core\Audit;
use App\Modules\Core\Models\Membership;
use App\Modules\Core\Models\Role;
use App\Modules\Core\ResourceCatalog;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Organization\Models\Position;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use App\Modules\Organization\OrganizationService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ResourceController extends Controller
{
    private function access(Request $r, array $def, ?int $unit = null): void
    {
        abort_unless($def[3] ? app(Access::class)->global($r->user(), $def[2]) : app(Access::class)->can($r->user(), $def[2], $unit), 403);
    }

    public function index(Request $r, string $resource)
    {
        $def = ResourceCatalog::get($resource);
        $this->access($r, $def);
        $q = $def[1]::query();
        if(in_array($resource,['jenis-unit','jabatan']))$q->with('latestSotk');
        if($resource==='pejabat')$q->with(['position.latestSotk','unit.type']);
        if($resource==='unit')$q->with('type.latestSotk');
        if (! $def[3]) {
            $q->whereIn($resource === 'unit' ? 'id' : 'unit_id', app(Access::class)->allowedUnits($r->user(), $def[2]));
        }$search = trim((string) $r->query('q'));
        if ($search !== '') {
            $field = isset($def[4]['name']) ? 'name' : (isset($def[4]['person_name']) ? 'person_name' : (isset($def[4]['key']) ? 'key' : 'external_id'));
            $q->where($field, 'like', '%'.$search.'%');
        }$items = $q->orderByDesc('id')->paginate(20)->withQueryString();
        $edit = null;
        if ($r->query('edit')) {
            $edit = $def[1]::findOrFail($r->integer('edit'));
            $this->access($r, $def, $resource === 'unit' ? $edit->id : $edit->unit_id);
        }
        $unitIds = app(Access::class)->allowedUnits($r->user(), $def[2]);
        $options = ['category'=>['faculty'=>'Fakultas','department'=>'Departemen','program'=>'Program Studi','other'=>'Unit lainnya'],'unit_id' => Unit::whereIn('id', $unitIds)->pluck('name', 'id'), 'parent_id' => Unit::whereIn('id', $unitIds)->pluck('name', 'id'), 'unit_type_id' => UnitType::pluck('name', 'id'), 'position_id' => Position::pluck('name', 'id'), 'data_source_id' => DataSource::pluck('name', 'id')];

        $unitTypeMap=Unit::whereIn('id',$unitIds)->pluck('unit_type_id','id');
        $positionTypeMap=Position::pluck('unit_type_id','id');
        return view('resources.index', compact('def', 'items', 'resource', 'edit', 'options','unitTypeMap','positionTypeMap'));
    }

    public function save(Request $r, string $resource, ?int $id = null)
    {
        $def = ResourceCatalog::get($resource);
        $this->access($r, $def);
        $model = $id ? $def[1]::findOrFail($id) : new $def[1];
        if ($id && ! $def[3]) {
            $this->access($r, $def, $resource === 'unit' ? $model->id : $model->unit_id);
        }
        $rules = [];
        foreach ($def[4] as $field => $label) {
            $rules[$field] = 'nullable|string|max:255';
        }
        foreach (['active', 'global_access', 'scheduled', 'permission_confirmed', 'extraction_validated'] as $f) {
            if (isset($rules[$f])) {
                $rules[$f] = 'required|boolean';
            }
        }
        foreach (['profile', 'duties', 'authority', 'description', 'value'] as $f) {
            if (isset($rules[$f])) {
                $rules[$f] = 'nullable|string|max:20000';
            }
        }
        foreach (['name', 'code', 'key', 'person_name', 'external_id'] as $f) {
            if (isset($rules[$f])) {
                $rules[$f] = 'required|string|max:255';
            }
        }
        foreach (['unit_type_id' => 'unit_types', 'unit_id' => 'units', 'position_id' => 'positions', 'data_source_id' => 'data_sources'] as $f => $table) {
            if (isset($rules[$f])) {
                $rules[$f] = $f==='unit_type_id'?['required','integer',Rule::exists('unit_types','id')->whereNull('deleted_at')]:'required|integer|exists:'.$table.',id';
            }
        }
        if (isset($rules['parent_id'])) {
            $rules['parent_id'] = 'nullable|integer|exists:units,id';
        }
        foreach (['starts_on', 'ends_on'] as $f) {
            if (isset($rules[$f])) {
                $rules[$f] = ($f === 'starts_on' || $resource === 'periode' ? 'required' : 'nullable').'|date'.($f === 'ends_on' ? '|after_or_equal:starts_on' : '');
            }
        }
        foreach (['url', 'external_url'] as $f) {
            if (isset($rules[$f])) {
                $rules[$f] = ($f === 'url' ? 'required' : 'nullable').'|url:http,https|max:255';
            }
        }
        if ($resource === 'pengguna') {
            $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)];
            $rules['password'] = array_merge([$id ? 'nullable' : 'required'], \App\Modules\Core\PasswordPolicy::rules());
        }
        if ($resource === 'role') {
            $rules['permissions'] = ['required', 'array'];
            $rules['permissions.*'] = [Rule::in(array_merge(['*'], Access::permissions()))];
        }
        if ($resource === 'pemetaan') {
            $rules['external_id'] = ['required', 'string', 'max:255', Rule::unique('external_identifiers')->where('data_source_id', $r->input('data_source_id'))->ignore($id)];
            $rules['unit_id'] = ['required', 'integer', 'exists:units,id', Rule::unique('external_identifiers')->where('data_source_id', $r->input('data_source_id'))->ignore($id)];
        } foreach (['code', 'key'] as $unique) {
            if (isset($rules[$unique])) {
                $rules[$unique] = ['required', 'string', 'max:255', Rule::unique($model->getTable(), $unique)->ignore($id)];
            }
        } if (isset($rules['name']) && ! in_array($resource, ['unit', 'pengguna'])) {
            $rules['name'] = ['required', 'string', 'max:255', Rule::unique($model->getTable(), 'name')->ignore($id)];
        } if($resource==='jenis-unit'){$rules['category']=['required',Rule::in(['faculty','department','program','other'])];$rules['sotk_file']=['nullable','file','mimes:pdf','mimetypes:application/pdf','max:20480'];} if($resource==='jabatan'){$rules['name']=['required','string','max:255',Rule::unique('positions','name')->where('unit_type_id',$r->input('unit_type_id'))->ignore($id)];$rules['sotk_file']=['nullable','file','mimes:pdf','mimetypes:application/pdf','max:20480'];} $data = $r->validate($rules);
        if($resource==='role'&&$id&&Membership::where('user_id',$r->user()->id)->where('role_id',$id)->exists()&&(!$data['global_access']||(!in_array('*',$data['permissions'])&&!in_array('administration.manage',$data['permissions']))))return back()->withErrors(['permissions'=>'Jangan mencabut izin administrasi dari role akun yang sedang digunakan. Gunakan administrator lain.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        if ($resource === 'sumber' && $id && $data['code'] !== $model->code) {
            abort(422, 'Kode sumber yang sudah tersimpan tidak dapat diubah.');
        } if ($resource === 'sumber' && ($data['active'] || $data['scheduled']) && $data['code'] !== 'simantuku') {
            abort(422, 'Sumber belum memiliki konektor resmi.');
        }
        if ($resource === 'pengguna' && $id === $r->user()->id) {
            abort_if(! $data['active'], 422, 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        if ($resource === 'sumber' && (($data['code'] === 'simantuku' && $data['url'] !== config('simko.base_url')) || in_array($data['code'], ['neosiak', 'neosisdam']) && ($data['active'] || $data['scheduled']))) {
            abort(422, 'Konektor ini belum mendukung perubahan akses tersebut.');
        }
        if (isset($data['unit_id'])) {
            $this->access($r, $def, (int) $data['unit_id']);
        }
        if ($resource === 'unit') {
            if (! $id && ! app(Access::class)->global($r->user(), $def[2]) && empty($data['parent_id'])) {
                abort(403);
            }
            if (! empty($data['parent_id']) && (!$id || $data['parent_id'] != $model->parent_id)) {
                $this->access($r, $def, (int) $data['parent_id']);
            }
            if ($id && ! app(Access::class)->global($r->user(), $def[2]) && ($data['parent_id'] ?? null) != $model->parent_id) {
                abort(403, 'Perubahan induk memerlukan administrator.');
            }
            app(OrganizationService::class)->save($data, $id ? $model : null);
        } elseif($resource==='jenis-unit') {
            app(\App\Modules\Organization\SotkService::class)->saveType($model,$data,$r->file('sotk_file'));
        } elseif($resource==='jabatan') {
            app(\App\Modules\Organization\SotkService::class)->savePosition($model,$data,$r->file('sotk_file'));
        } elseif($resource==='pejabat') {
            app(\App\Modules\Organization\AppointmentService::class)->save($model,$data);
        } else {
            if ($resource === 'pengguna') {
                if (empty($data['password'])) {
                    unset($data['password']);
                } else {
                    $data['password'] = Hash::make($data['password']);
                }
            }DB::transaction(function () use ($model, $data) {
                $before = $model->exists ? $model->toArray() : null;
                $model->fill($data)->save();
                Audit::record($before ? 'updated' : 'created', $model, $before);
            });
        }

        return redirect()->route('resources.index', $resource)->with('status', 'Data disimpan.');
    }

    public function delete(Request $r, string $resource, int $id)
    {
        $def = ResourceCatalog::get($resource);
        $model = $def[1]::findOrFail($id);
        $this->access($r, $def, $resource === 'unit' ? $model->id : $model->unit_id);
        abort_if(in_array($resource, ['pengguna', 'sumber']), 422, 'Gunakan perubahan status atau hak akses; penghapusan master ini dibatasi.');
        try {
            DB::transaction(function () use ($model) {
                if($model instanceof UnitType||$model instanceof Position)$model=$model::whereKey($model->id)->lockForUpdate()->firstOrFail();
                $before=$model->toArray();
                $model->delete();
                Audit::record('deleted', $model, $before);
            });
        } catch (QueryException $e) {
            return back()->withErrors(['delete' => 'Data masih dipakai atau berelasi; nonaktifkan bila tersedia.']);
        }

        return back()->with('status', in_array($resource,['jenis-unit','jabatan'])?'Data dihapus dari daftar aktif. Riwayat dan PDF SOTK tetap tersimpan dalam arsip.':'Data dihapus.');
    }

    public function memberships(Request $r)
    {
        abort_unless(app(Access::class)->global($r->user(), 'administration.manage'), 403);
        $users = User::orderBy('name')->get();
        $roles = Role::all();
        $units = Unit::orderBy('name')->get();
        $grants = DB::table('memberships')->join('users', 'users.id', '=', 'memberships.user_id')->join('roles', 'roles.id', '=', 'memberships.role_id')->join('units', 'units.id', '=', 'memberships.unit_id')->select('memberships.id', 'users.name as user', 'roles.name as role', 'units.name as unit')->get();

        return view('resources.memberships', compact('users', 'roles', 'units', 'grants'));
    }

    public function grant(Request $r)
    {
        abort_unless(app(Access::class)->global($r->user(), 'administration.manage'), 403);
        $data = $r->validate(['user_id' => 'required|exists:users,id', 'role_id' => 'required|exists:roles,id', 'unit_id' => 'required|exists:units,id']);
        DB::transaction(function () use ($data) {
            $m = Membership::firstOrCreate($data);
            Audit::record('access.granted', $m);
        });

        return back()->with('status', 'Hak akses disimpan.');
    }

    public function revoke(Request $r, int $id)
    {
        abort_unless(app(Access::class)->global($r->user(), 'administration.manage'), 403);
        $m = Membership::findOrFail($id);
        abort_if($m->user_id === $r->user()->id, 422, 'Tidak dapat mencabut penugasan sendiri.');
        DB::transaction(function () use ($m) {
            Audit::record('access.revoked', $m);
            $m->delete();
        });

        return back()->with('status', 'Hak akses dicabut.');
    }
}
