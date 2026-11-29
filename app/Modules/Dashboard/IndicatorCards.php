<?php

namespace App\Modules\Dashboard;

use Illuminate\Support\Collection;

class IndicatorCards
{
    private const COLORS = ['#2563eb', '#0d9488', '#8b5cf6', '#f59e0b', '#e11d48', '#0891b2', '#64748b'];

    public static function displayPeriod(string $period): string
    {
        $period = trim(preg_replace('/(?:[;,.]\s*)?periode indikator perlu verifikasi\.?/iu', '', $period));

        $period = preg_replace('/^(?:Konteks\s+TS|TS|Periode)\s*:?\s*(?=20\d{2})/iu', '', $period);

        return preg_match('/^(?:periode sumber tidak dinyatakan|periode sumber perlu diverifikasi|periode indikator perlu verifikasi)$/iu', $period) || $period === '' ? '—' : $period;
    }

    public function periodKind(string $period): ?string
    {
        if (preg_match('/^20\d{2}$/', $period)) {
            return 'year';
        }
        if (preg_match('/^(20\d{2})\/(20\d{2})(?:\s*\((Gasal|Genap)\))?$/i', $period, $m) && ((int) $m[2] === (int) $m[1] + 1)) {
            return isset($m[3]) ? 'semester' : 'academic-year';
        }
        if (preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/', $period, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return 'date';
        }

        return null;
    }

    public function build(Collection $snapshots, Collection $units, array $sources = []): Collection
    {
        $priority = ['graduates', 'new_students', 'active_students', 'lecturers_homebase', 'lecturers_ratio', 'student_lecturer_ratio', 'accreditation', 'faculty_aee'];
        $latest = $snapshots->sortByDesc('id')->sortByDesc('fetched_at')->unique(fn ($r) => json_encode([$r->unit_id, $r->indicator, $r->data_source_id, $r->measure, $r->period]));

        return $latest->groupBy(fn ($r) => json_encode([$r->indicator, $r->data_source_id, $r->measure]))->map(function (Collection $records) use ($units, $sources) {
            $first = $records->first();
            $ordered = $records->sort(fn ($a, $b) => strnatcasecmp($a->period, $b->period) ?: ($a->unit_id <=> $b->unit_id))->values();
            $numeric = $ordered->filter(fn ($r) => $this->periodKind($r->period) !== null && ($r->value === null || is_numeric($r->value)));
            $kinds = $numeric->map(fn ($r) => $this->periodKind($r->period))->unique();
            $periods = $numeric->pluck('period')->unique()->sort(SORT_NATURAL)->values();
            if ($kinds->count() === 1 && $periods->count() > 1 && in_array($kinds->first(), ['year', 'academic-year'], true)) {
                $firstYear = (int) substr($periods->first(), 0, 4);
                $lastYear = (int) substr($periods->last(), 0, 4);
                $periods = collect(range($firstYear, $lastYear))->map(fn ($year) => $kinds->first() === 'year' ? (string) $year : $year.'/'.($year + 1));
            }

            $chart = null;
            $unitIds = $records->pluck('unit_id')->unique()->sort()->values();
            // Never connect academic/calendar periods, textual indicators, unknown periods or different sources/measures.
            $hasText = $ordered->contains(fn ($r) => $r->value !== null && ! is_numeric($r->value));
            if (! $hasText && $kinds->count() === 1 && $periods->count() > 1 && $numeric->whereNotNull('value')->count() > 1) {
                $datasets = [];
                foreach ($unitIds as $index => $unitId) {
                    $rows = $numeric->where('unit_id', $unitId)->keyBy('period');
                    $color = self::COLORS[$index % count(self::COLORS)];
                    $datasets[] = ['label' => $units->firstWhere('id', $unitId)?->name ?? 'Unit '.$unitId, 'data' => $periods->map(fn ($period) => isset($rows[$period]) && $rows[$period]->value !== null ? (float) $rows[$period]->value : null)->all(), 'validationStatuses' => $periods->map(fn ($period) => $rows[$period]->validation_status ?? null)->all(), 'borderColor' => $color, 'backgroundColor' => $color, 'borderWidth' => 2.5, 'pointRadius' => 4, 'pointHoverRadius' => 6, 'tension' => 0.2, 'spanGaps' => false];
                }
                $chart = ['labels' => $periods->all(), 'datasets' => $datasets];
            }
            $latestRow = $records->sortByDesc('id')->sortByDesc('fetched_at')->first();
            if ($unitIds->count() === 1 && $kinds->count() === 1 && $periods->isNotEmpty()) {
                $latestRow = $ordered->first(fn ($r) => $r->period === $periods->last()) ?? $latestRow;
            }
            $statuses = $records->pluck('validation_status')->unique();

            return ['indicator' => $first->indicator, 'label' => config('indicators.'.$first->indicator, $first->indicator), 'source_id' => $first->data_source_id, 'source' => $sources[$first->data_source_id] ?? 'Sumber #'.$first->data_source_id, 'measure' => $first->measure, 'records' => $ordered, 'unit_count' => $unitIds->count(), 'period_count' => $records->pluck('period')->unique()->count(), 'chart' => $chart, 'latest' => $latestRow, 'updated_at' => $records->max('fetched_at'), 'status' => $statuses->count() === 1 ? $statuses->first() : 'mixed', 'uncertain_period' => $records->contains(fn ($r) => $this->periodKind($r->period) === null), 'mixed_periods' => $kinds->count() > 1];
        })->sort(function ($a, $b) use ($priority) {
            $x = array_search($a['indicator'], $priority, true);
            $y = array_search($b['indicator'], $priority, true);

            return ($x === false ? 100 : $x) <=> ($y === false ? 100 : $y) ?: strnatcasecmp($a['indicator'],$b['indicator']);
        })->values();
    }
}
