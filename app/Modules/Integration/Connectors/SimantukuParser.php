<?php

namespace App\Modules\Integration\Connectors;

use Symfony\Component\DomCrawler\Crawler;

class SimantukuParser
{
    public function programs(string $html): array
    {
        $out = [];
        $crawler = new Crawler($html);
        $crawler->filter('.prodi-item')->each(function (Crawler $node) use (&$out) {
            if (! preg_match('/Kode Dikti\s*:\s*(\d{5})/u', $node->text(), $m)) {
                return;
            }$links = $node->filter('a')->each(fn ($a) => ['text' => trim($a->text()), 'url' => $a->attr('href')]);
            foreach ($links as $link) {
                if ($link['text'] !== 'Detail') {
                    continue;
                }if (parse_url($link['url'], PHP_URL_HOST) !== 'simantuku.univpancasila.ac.id') {
                    continue;
                }$headings = $node->filter('h3')->each(fn ($h) => trim($h->text()));
                $out[$m[1]] = ['code' => $m[1], 'name' => implode(' ', $headings), 'url' => $link['url']];
            }
        });
        if (! $out) {
            throw new \RuntimeException('Struktur daftar Prodi tidak dikenali.');
        }

        return $out;
    }

    public function discoveryUrls(string $html): array
    {
        $urls = [];
        // HTML5 sanitization removes @click attributes; inspect only allowlisted URL literals, never execute them.
        preg_match_all('/window\.location\.href\s*=\s*[\'"](\?jenjang=(?:S1|S2|S3|D3|D4|Profesi))[\'"]/', $html, $matches);
        foreach ($matches[1] as $query) $urls[] = config('simko.base_url').'/daftar-prodi'.$query;
        return array_values(array_unique($urls));
    }

    public function faculty(string $html,string $externalId):array
    {
        $c=new Crawler($html);
        $year=$c->filter('select[name="tahun"] option[selected]')->first()->attr('value');
        if(!is_string($year)||!preg_match('/^20\d{2}$/',$year))throw new \RuntimeException('Periode indikator fakultas tidak dapat diverifikasi.');
        if(!preg_match('/const\s+labels\s*=\s*(\[[^;]+\]);/s',$html,$a)||!preg_match('/const\s+series\s*=\s*(\[[^;]+\]);/s',$html,$b))throw new \RuntimeException('Struktur indikator fakultas tidak dikenali.');
        $labels=json_decode($a[1],true);$series=json_decode($b[1],true);
        if(!is_array($labels)||($series[0]['name']??null)!=='AEE'||count($labels)!==count($series[0]['data']??[]))throw new \RuntimeException('Data AEE fakultas tidak konsisten.');
        $index=array_search(substr($externalId,strlen('faculty:')),$labels,true);if($index===false)return [];
        $value=$series[0]['data'][$index];if($value!==null&&(!is_numeric($value)||$value<0||$value>100))throw new \RuntimeException('Nilai AEE fakultas tidak valid.');
        return [['indicator'=>'faculty_aee','value'=>$value===null?null:(string)$value,'measure'=>'%','period'=>$year]];
    }

    public function detail(string $html, string $code): array
    {
        $c = new Crawler($html);
        if (! preg_match('/Kode Dikti\s*:\s*'.preg_quote($code, '/').'\b/u', $c->text())) {
            throw new \RuntimeException('Identitas halaman tidak sesuai pemetaan.');
        }
        $rows = [];
        $labels = $c->filter('h3');
        $labels->each(function (Crawler $h) use (&$rows) {
            if (trim($h->text()) === 'Nilai') {
                $next = $h->nextAll()->first();
                if ($next->count() && preg_match('/^(UNGGUL|BAIK SEKALI|BAIK|A|B|C)$/i', trim($next->text()))) {
                    $rows[] = ['indicator' => 'accreditation', 'value' => trim($next->text()), 'measure' => 'peringkat', 'period' => 'tanggal pengambilan'];
                }
            }
        });
        $seen = [];
        $c->filter('.accordion-wrapper')->each(function (Crawler $section) use (&$rows, &$seen) {
            $button = $section->filter('button')->first();
            if (!$button->count()) return;
            $title = $button->filter('p')->first()->text('');
            $scalar = null;
            if (trim($title) === 'Jumlah Dosen Homebase') $scalar = ['lecturers_homebase','orang'];
            if (str_contains($title,'Rasio Mahasiswa Aktif') && str_contains($title,'DPR')) {
                $scalar = ['student_lecturer_ratio','mahasiswa / dosen DPR'];
                $section->filter('p')->each(function (Crawler $p) use (&$rows, &$seen) {
                    $key = match(trim($p->text())) {'Mahasiswa Aktif'=>'active_students','Dosen Penghitung Rasio (DPR)'=>'lecturers_ratio',default=>null};
                    if (!$key) return;
                    $value = trim($p->nextAll()->first()->text(''));
                    if (preg_match('/^\d+$/',$value) && !isset($seen[$key])) {
                        $rows[]=['indicator'=>$key,'value'=>$value,'measure'=>'orang','period'=>'periode sumber tidak dinyatakan']; $seen[$key]=true;
                    }
                });
            }
            if ($scalar) {
                $button->filter('p')->each(function(Crawler $p) use (&$rows,&$seen,$scalar) {
                    $next = $p->nextAll()->first()->text('');
                    $value = trim($p->text());
                    if (in_array(trim($next),['DH','RMD'],true) && preg_match('/^\d+(?:\.\d+)?$/',$value) && !isset($seen[$scalar[0]])) {
                        $rows[]=['indicator'=>$scalar[0],'value'=>$value,'measure'=>$scalar[1],'period'=>'periode sumber tidak dinyatakan']; $seen[$scalar[0]]=true;
                    }
                });
            }
        });
        // Public aggregate KPI values only. Preserve the source TS as context, never infer an academic period.
        $sourceYear = null;
        $c->filter('h3')->each(function(Crawler $h)use(&$sourceYear){if(str_contains($h->text(),'Tahun penuh terakhir')){$next=trim($h->nextAll()->first()->text(''));if(preg_match('/^20\d{2}$/',$next))$sourceYear=$next;}});
        $kpis=[1=>'RPPM',3=>'PDTT',5=>'RPL',6=>'PDJA',7=>'PK1MTK',8=>'PK2MTK',9=>'PK1,5MTK',10=>'RPMP',11=>'PLTLK',12=>'RPPID',13=>'PKMEMBDPS',14=>'RPKID'];
        $c->filter('.accordion-wrapper')->each(function(Crawler $section)use(&$rows,$kpis,$sourceYear){
            $button=$section->filter('button')->first();if(!$button->count())return;
            $labels=$button->filter('p')->each(fn($p)=>trim($p->text()));$number=null;
            foreach($labels as $text)if(preg_match('/^Kinerja (\d+)$/',$text,$m))$number=(int)$m[1];
            if(!isset($kpis[$number]))return;
            $abbr=$kpis[$number];
            $button->filter('p')->each(function(Crawler $p)use(&$rows,$number,$abbr,$sourceYear){
                $value=trim($p->text());$next=trim($p->nextAll()->first()->text(''));
                if($next===$abbr&&preg_match('/^-?\d+(?:\.\d+)?%$/',$value))$rows[]=['indicator'=>'simantuku_kpi_'.$number,'value'=>rtrim($value,'%'),'measure'=>'%','period'=>$sourceYear?'Konteks TS '.$sourceYear.'; periode indikator perlu verifikasi':'periode sumber tidak dinyatakan'];
            });
        });
        // Only parse named chart configurations; never execute remote JavaScript.
        foreach (['chartPemutu1Options' => 'new_students', 'chartPemutu5Options' => 'graduates'] as $var => $indicator) {
            if (! preg_match('/const\s+'.preg_quote($var, '/').'\s*=\s*\{(.*?)new ApexCharts/s', $html, $m)) {
                continue;
            }
            if (! preg_match('/categories:\s*(\[[^\]]*\])/s', $m[1], $cats) || ! preg_match('/series:\s*\[\s*\{.*?data:\s*(\[[^\]]*\])/s', $m[1], $values)) {
                continue;
            }
            $periods = json_decode($cats[1], true);
            $numbers = json_decode($values[1], true);
            if (! is_array($periods) || ! is_array($numbers) || count($periods) !== count($numbers)) {
                throw new \RuntimeException('Panjang periode dan nilai grafik tidak cocok.');
            }
            foreach ($periods as $i => $period) {
                $value = $numbers[$i];
                if (! preg_match('/^20\d{2}(\/20\d{2})?$/', (string) $period) || ($value !== null && (! is_numeric($value) || $value < 0 || floor($value) != $value))) {
                    throw new \RuntimeException('Nilai atau periode indikator tidak valid.');
                }$rows[] = ['indicator' => $indicator, 'value' => $value === null ? null : (string) $value, 'measure' => 'orang', 'period' => (string) $period];
            }
        }

        return $rows;
    }
}
