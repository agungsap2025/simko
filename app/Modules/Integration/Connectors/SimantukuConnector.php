<?php

namespace App\Modules\Integration\Connectors;

use App\Modules\Core\Audit;
use App\Modules\Integration\Models\DataSource;
use App\Modules\Integration\Models\ExternalIdentifier;
use App\Modules\Integration\Models\RawPayload;
use App\Modules\Integration\Models\Snapshot;
use App\Modules\Integration\Models\SyncRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SimantukuConnector implements Connector
{
    private function get(string $url): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_HOST) !== 'simantuku.univpancasila.ac.id') {
            throw new \RuntimeException('URL sumber tidak diizinkan.');
        }
        usleep(config('simko.request_delay_ms') * 1000);
        $r = Http::withOptions(['allow_redirects' => false])->withUserAgent('SIMKO/0.1 public aggregate research')->connectTimeout(10)->timeout(30)->get($url);
        $r->throw();
        if ($r->status() !== 200 || strlen($r->body()) > 5000000) {
            throw new \RuntimeException('Respons sumber tidak valid.');
        }

        return $r->body();
    }

    public function sync(?string $prodi = null, bool $dryRun = false, ?array $allowedUnits = null, ?int $actorId = null): array
    {
        $lock = Cache::lock('simko-sync-simantuku', 900);
        if (! $lock->get()) {
            throw new \RuntimeException('Sinkronisasi sedang berjalan.');
        }$run = null;
        try {
            $source = DataSource::where('code', 'simantuku')->where('active', true)->firstOrFail();
            $maps = ExternalIdentifier::where('data_source_id', $source->id)->when($prodi, fn ($q) => $q->where('external_id', $prodi))->when($allowedUnits !== null, fn ($q) => $q->whereIn('unit_id', $allowedUnits))->get();
            if ($maps->isEmpty()) {
                throw new \RuntimeException('Pemetaan Prodi tidak tersedia dalam cakupan akses.');
            }
            if (! $dryRun) {
                $run = SyncRun::create(['data_source_id' => $source->id, 'status' => 'running', 'started_at' => now(), 'requested_by'=>$actorId,'unit_ids'=>$maps->pluck('unit_id')->map(fn($id)=>(int)$id)->all()]);
            }
            $facultyMaps=$maps->filter(fn($map)=>str_starts_with($map->external_id,'faculty:'));
            $programMaps=$maps->reject(fn($map)=>str_starts_with($map->external_id,'faculty:'));
            $base = config('simko.base_url');
            $robots = $this->get($base.'/robots.txt');
            // Conservative policy: refuse any disallow directive; public permission is reviewed independently.
            if (preg_match('/^\s*Disallow:\s*\S+/mi', $robots)) {
                throw new \RuntimeException('robots.txt membatasi akses; perlu peninjauan pengelola.');
            }
            $parser = new SimantukuParser;
            $html = $this->get($base.'/daftar-prodi');
            $list = $parser->programs($html);
            $payloads = [];
            $retain = fn(array $items) => json_encode(array_intersect_key($items, array_flip($maps->pluck('external_id')->all())), JSON_UNESCAPED_UNICODE);
            $payloads[] = [$base.'/daftar-prodi', $retain($list)];
            foreach ($parser->discoveryUrls($html) as $url) {
                if ($programMaps->every(fn($map)=>isset($list[$map->external_id]))) break;
                if (str_ends_with($url,'jenjang=S1')) continue;
                $page = $this->get($url);
                $discovered = $parser->programs($page);
                $payloads[] = [$url,$retain($discovered)];
                foreach ($discovered as $code=>$item) {
                    if (isset($list[$code]) && $list[$code]['url'] !== $item['url']) throw new \RuntimeException('Kode Prodi memiliki tautan detail yang bertentangan.');
                    $list[$code]=$item;
                }
            }
            $records = [];
            $missing = [];
            foreach ($programMaps as $map) {
                $item = $list[$map->external_id] ?? null;
                if (! $item) {
                    $missing[] = $map->external_id;

                    continue;
                }$records[] = ['map' => $map, 'url' => $item['url'], 'row' => ['indicator' => 'program_identity', 'value' => $item['name'], 'measure' => 'nama Prodi', 'period' => 'tanggal pengambilan']];
                $detail = $this->get($item['url']);
                $detailRows = $parser->detail($detail, $map->external_id);
                $payloads[] = [$item['url'], json_encode(['identity' => $item, 'aggregates' => $detailRows], JSON_UNESCAPED_UNICODE)];
                foreach ($detailRows as $row) {
                    $records[] = ['map' => $map, 'url' => $item['url'], 'row' => $row];
                }
            }
            if ($facultyMaps->isNotEmpty()) {
                $url=$base.'/capaian-iku-fakultas';$facultyHtml=$this->get($url);$rawFaculty=[];
                foreach($facultyMaps as $map){$facultyRows=$parser->faculty($facultyHtml,$map->external_id);if(!$facultyRows)$missing[]=$map->external_id;foreach($facultyRows as $row){$records[]=['map'=>$map,'url'=>$url,'row'=>$row];$rawFaculty[]=['external_id'=>$map->external_id,'row'=>$row];}}
                $payloads[]=[$url,json_encode($rawFaculty,JSON_UNESCAPED_UNICODE)];
            }
            if (! $records) {
                throw new \RuntimeException('Tidak ada data FTUP terpetakan.');
            }
            if (! $dryRun) {
                DB::transaction(function () use ($records, $payloads, $source, $run, $missing) {
                    foreach ($payloads as [$url,$body]) {
                        RawPayload::create(['sync_run_id' => $run->id, 'url' => $url, 'body' => $body, 'sha256' => hash('sha256', $body), 'fetched_at' => now()]);
                    }foreach ($records as $record) {
                        $m = $record['map'];
                        $r = $record['row'];
                        $period = $r['period'] === 'tanggal pengambilan' ? now()->toDateString() : $r['period'];
                        $fingerprint = hash('sha256', json_encode([$source->id, $m->unit_id, $r['indicator'], $period, $r['value'], $r['measure']], JSON_UNESCAPED_UNICODE));
                        Snapshot::firstOrCreate(['fingerprint' => $fingerprint], ['data_source_id' => $source->id, 'unit_id' => $m->unit_id, 'sync_run_id' => $run->id, 'source_url' => $record['url'], 'indicator' => $r['indicator'], 'value' => $r['value'], 'measure' => $r['measure'], 'period' => $period, 'validation_status' => 'pending', 'fetched_at' => now()]);
                        $m->update(['external_url' => $record['url']]);
                    }$run->update(['status' => $missing ? 'partial' : 'success', 'records' => count($records), 'unit_counts'=>collect($records)->countBy(fn($record)=>(string)$record['map']->unit_id)->all(), 'message' => $missing ? 'Identitas belum ditemukan: '.implode(', ', $missing) : 'Validasi struktur berhasil; pengesahan data masih diperlukan.', 'finished_at' => now()]);
                    Audit::record('synchronized', $run);
                });
            }

            return ['records' => count($records), 'missing' => $missing, 'dry_run' => $dryRun];
        } catch (\Throwable $e) {
            if ($run) {
                $run->update(['status' => 'failed', 'message' => 'Sinkronisasi gagal: '.get_class($e).($e instanceof \Illuminate\Http\Client\RequestException?' (HTTP '.$e->response->status().')':''), 'finished_at' => now()]);
            }throw $e;
        } finally {
            $lock->release();
        }
    }
}
