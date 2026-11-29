<?php

namespace App\Http\Controllers;

use App\Modules\Core\Access;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Integration\Models\Snapshot;
use App\Modules\Integration\Models\SyncRun;
use App\Modules\Organization\Models\Unit;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'dashboard.view');
        abort_unless($ids, 403);
        $units = Unit::whereIn('id', $ids)->with('type.latestSotk')->orderBy('name')->get();
        $selected = $r->integer('unit') ?: ($units->firstWhere('code', 'FTUP')?->id ?? $units->first()->id);
        abort_unless(in_array($selected, $ids), 403);
        $scope = [$selected];
        $front = $scope;
        while ($front) {
            $front = Unit::whereIn('parent_id', $front)->whereIn('id', $ids)->whereNotIn('id', $scope)->pluck('id')->all();
            $scope = array_merge($scope, $front);
        }$current = $units->firstWhere('id', $selected);
        $scoped = $units->whereIn('id', $scope);
        $snapshots = Snapshot::whereIn('unit_id', $scope)->orderByDesc('fetched_at')->orderByDesc('id')->get()->unique(fn ($s) => $s->unit_id.'|'.$s->indicator.'|'.$s->period)->values();
        $prodi = $scoped->filter(fn ($u) => $u->type->category === 'program');
        $departments = $scoped->filter(fn ($u) => $u->type->category === 'department');
        $lastUpdated = $snapshots->max('fetched_at');
        $periods = $snapshots->whereIn('indicator', ['new_students', 'graduates'])->pluck('period')->unique()->sort()->values();
        $chart = ['labels' => $periods->all(), 'datasets' => []];
        foreach (['new_students' => 'Mahasiswa baru', 'graduates' => 'Lulusan'] as $key => $label) {
            $chart['datasets'][] = ['label' => $label, 'data' => $periods->map(function ($period) use ($snapshots, $key, $prodi) {
                $rows = $snapshots->where('indicator', $key)->where('period', $period)->whereNotNull('value');

                return $rows->count() === $prodi->count() && $prodi->count() > 0 ? $rows->sum(fn ($s) => (int) $s->value) : null;
            })->all(), 'borderColor' => $key === 'new_students' ? '#2563eb' : '#10b981', 'backgroundColor' => $key === 'new_students' ? '#2563eb' : '#10b981', 'spanGaps' => false];
        }$sync = SyncRun::where(function($q)use($scope,$snapshots){$q->whereIn('id',$snapshots->pluck('sync_run_id'));foreach($scope as $unitId)$q->orWhereJsonContains('unit_ids',(int)$unitId);})->latest('started_at')->first();

        $unitPositions=\App\Modules\Organization\Models\Position::where('unit_type_id',$current->unit_type_id)->with('latestSotk')->orderBy('name')->get();
        $summary=[];foreach(['active_students','lecturers_homebase'] as $indicator){$latest=$snapshots->where('indicator',$indicator)->unique('unit_id')->values();$summary[$indicator]=$prodi->count()===1&&$current->type->category==='program'?$latest->first():null;}
        return view('dashboard.index', compact('unitPositions','summary','units', 'current', 'prodi', 'departments', 'snapshots', 'lastUpdated', 'chart', 'sync'));
    }

    public function organization(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'organization.view');
        abort_unless($ids, 403);
        $units = Unit::whereIn('id', $ids)->with('type.latestSotk')->orderBy('name')->get();

        return view('organization.tree', compact('units'));
    }

    public function audit(Request $r)
    {
        abort_unless(app(Access::class)->can($r->user(), 'audit.view'), 403);
        $logs = AuditLog::when(!app(Access::class)->global($r->user(),'audit.view'),fn($q)=>$q->whereIn('unit_id',app(Access::class)->allowedUnits($r->user(),'audit.view')))->latest('id')->paginate(30);

        return view('resources.audit', compact('logs'));
    }
}
