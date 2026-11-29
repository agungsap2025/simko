<?php

namespace App\Http\Controllers;

use App\Modules\Core\Access;
use App\Modules\Core\Audit;
use App\Modules\Integration\Jobs\SyncSimantuku;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\Snapshot;
use App\Modules\Integration\Models\SyncRun;
use App\Modules\Organization\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IntegrationController extends Controller
{
    public function index(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'integration.view');
        abort_unless($ids, 403);
        $rows = Snapshot::whereIn('unit_id', $ids)->orderByDesc('id')->paginate(30);
        $runs = SyncRun::whereIn('id', Snapshot::whereIn('unit_id', $ids)->select('sync_run_id'))->orWhere(fn ($q) => $q->whereRaw(app(Access::class)->global($r->user(), 'integration.view') ? '1=1' : '1=0'))->latest('started_at')->limit(20)->get();
        $sources = DataSource::all();
        $unitNames = Unit::whereIn('id', $ids)->pluck('name', 'id');

        return view('integration.index', compact('rows', 'runs', 'sources', 'unitNames'));
    }

    public function sync(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'integration.sync');
        abort_unless($ids, 403);
        SyncSimantuku::dispatch($ids);

        return back()->with('status', 'Sinkronisasi masuk antrean. Jalankan queue worker untuk memprosesnya.');
    }

    public function approve(Request $r, int $id)
    {
        $row = Snapshot::findOrFail($id);
        abort_unless(app(Access::class)->can($r->user(), 'integration.approve', $row->unit_id), 403);
        DB::transaction(function () use ($row, $r) {
            $locked = Snapshot::lockForUpdate()->findOrFail($row->id);
            abort_if($locked->approved_at, 422, 'Snapshot sudah disahkan.');
            $before = $locked->toArray();
            $locked->update(['validation_status' => 'approved', 'approved_at' => now(), 'approved_by' => $r->user()->id]);
            Audit::record('snapshot.approved', $locked, $before);
        });

        return back()->with('status', 'Snapshot disahkan dan dikunci.');
    }

    public function export(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'integration.view');
        abort_unless($ids, 403);

        return response()->streamDownload(function () use ($ids) {
            $names = Unit::pluck('name', 'id');
            $sources = DataSource::pluck('name', 'id');
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Sumber', 'URL', 'Unit', 'Indikator', 'Nilai', 'Satuan', 'Periode', 'Diambil', 'Validasi'], escape: '');
            foreach (Snapshot::whereIn('unit_id', $ids)->orderBy('id')->cursor() as $s) {
                $row = [$sources[$s->data_source_id] ?? $s->data_source_id, $s->source_url, $names[$s->unit_id] ?? $s->unit_id, $s->indicator, $s->value, $s->measure, $s->period, $s->fetched_at, $s->validation_status];
                $row = array_map(fn ($v) => is_string($v) && preg_match('/^[=+@\-\t\r]/', $v) ? "'".$v : $v, $row);
                fputcsv($f, $row, escape: '');
            }fclose($f);
        }, 'simko-snapshots.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
