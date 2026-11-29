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
        $global=app(Access::class)->global($r->user(),'integration.view');
        $runs=SyncRun::when(!$global,function($q)use($ids){$q->where(function($q)use($ids){$q->whereIn('id',Snapshot::whereIn('unit_id',$ids)->select('sync_run_id'));foreach($ids as $id)$q->orWhereJsonContains('unit_ids',(int)$id);});})->latest('started_at')->limit(20)->get();
        if(!$global)$runs->each(function($run)use($ids){$run->records=collect($run->unit_counts??[])->filter(fn($n,$id)=>in_array((int)$id,$ids))->sum();if($run->status==='partial')$run->message='Sebagian data sumber belum tersedia. Lihat snapshot dalam cakupan unit Anda.';});
        $sources = DataSource::all();
        $unitNames = Unit::whereIn('id', $ids)->pluck('name', 'id');

        return view('integration.index', compact('rows', 'runs', 'sources', 'unitNames'));
    }

    public function sync(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'integration.sync');
        abort_unless($ids, 403);
        SyncSimantuku::dispatch($ids,$r->user()->id);

        return back()->with('status', 'Sinkronisasi masuk antrean. Pantau hasilnya pada riwayat sinkronisasi.');
    }

    public function approve(Request $r, int $id)
    {
        $row = Snapshot::findOrFail($id);
        abort_unless(app(Access::class)->can($r->user(), 'integration.approve', $row->unit_id), 403);
        if(str_contains($row->period,'tidak dinyatakan')||str_contains($row->period,'perlu verifikasi'))return back()->withErrors(['period'=>'Validasi dan petakan periode sumber terlebih dahulu sebelum pengesahan.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        DB::transaction(function () use ($row, $r) {
            $locked = Snapshot::lockForUpdate()->findOrFail($row->id);
            abort_if($locked->approved_at, 422, 'Snapshot sudah disahkan.');
            $before = $locked->toArray();
            $locked->update(['validation_status' => 'approved', 'approved_at' => now(), 'approved_by' => $r->user()->id]);
            Audit::record('snapshot.approved', $locked, $before);
        });

        return back()->with('status', 'Snapshot disahkan dan dikunci.');
    }

    public function validatePeriod(Request $r,int $id)
    {
        $source=Snapshot::findOrFail($id);
        abort_unless(app(Access::class)->can($r->user(),'integration.approve',$source->unit_id),403);
        $d=$r->validate(['validated_period'=>'required|string|max:100','validation_note'=>'required|string|min:10|max:2000']);
        $period=trim($d['validated_period']);
        if($period===''||preg_match('/tidak dinyatakan|perlu verifikasi/i',$period))return back()->withErrors(['validated_period'=>'Isi periode yang telah diverifikasi berdasarkan sumber resmi.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        DB::transaction(function()use($source,$period,$d){
            $fingerprint=hash('sha256',json_encode([$source->data_source_id,$source->unit_id,$source->indicator,$period,$source->value,$source->measure],JSON_UNESCAPED_UNICODE));
            $row=Snapshot::firstOrCreate(['fingerprint'=>$fingerprint],['data_source_id'=>$source->data_source_id,'unit_id'=>$source->unit_id,'sync_run_id'=>$source->sync_run_id,'source_url'=>$source->source_url,'indicator'=>$source->indicator,'value'=>$source->value,'measure'=>$source->measure,'period'=>$period,'validation_status'=>'pending','fetched_at'=>$source->fetched_at,'derived_from_id'=>$source->id,'validation_note'=>$d['validation_note']]);
            Audit::record('snapshot.period.validated',$row);
        });
        return back()->with('status','Hasil pemetaan periode disimpan sebagai snapshot baru. Data sumber dan snapshot yang disahkan tetap dipertahankan. Tinjau snapshot baru sebelum pengesahan.');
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
