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
