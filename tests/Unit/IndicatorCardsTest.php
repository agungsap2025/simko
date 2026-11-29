<?php

namespace Tests\Unit;

use App\Modules\Dashboard\IndicatorCards;
use App\Modules\Integration\Models\Snapshot;
use Tests\TestCase;

class IndicatorCardsTest extends TestCase
{
    private function row(int $id, string $period, ?string $value, array $extra = []): Snapshot
    {
        return new Snapshot(array_replace(['id' => $id, 'unit_id' => 15, 'data_source_id' => 1, 'indicator' => 'graduates', 'measure' => 'orang', 'period' => $period, 'value' => $value, 'validation_status' => 'pending', 'fetched_at' => '2026-11-29 10:00:00', 'source_url' => 'https://example.test/aggregate'], $extra));
    }

    private function cards(array $rows)
    {
        return (new IndicatorCards)->build(collect($rows), collect([(object) ['id' => 15, 'name' => 'Prodi Elektro'], (object) ['id' => 16, 'name' => 'Prodi Lain']]), [1 => 'Sumber Fixture', 2 => 'Sumber Kedua']);
    }

    public function test_yearly_series_is_chronological_preserves_zero_and_has_gaps_for_missing_years(): void
    {
        $card = $this->cards([$this->row(1, '2025', '0'), $this->row(2, '2023', '5')])->first();
        $this->assertSame(['2023', '2024', '2025'], $card['chart']['labels']);
        $this->assertSame([5.0, null, 0.0], $card['chart']['datasets'][0]['data']);
        $this->assertSame('0', $card['latest']->value);
        $this->assertSame(2, $card['records']->count());
        $this->assertFalse($card['chart']['datasets'][0]['spanGaps']);
    }

    public function test_different_indicators_sources_and_measures_are_not_merged(): void
    {
        $cards = $this->cards([$this->row(1, '2025', '2'), $this->row(2, '2025', '3', ['indicator' => 'new_students']), $this->row(3, '2025', '4', ['data_source_id' => 2]), $this->row(4, '2025', '5', ['measure' => '%'])]);
        $this->assertCount(4, $cards);
        $this->assertCount(3, $cards->where('indicator', 'graduates'));
    }

    public function test_multiple_units_are_separate_datasets_with_no_summed_headline(): void
    {
        $card = $this->cards([$this->row(1, '2024', '3'), $this->row(2, '2025', '4'), $this->row(3, '2024', '7', ['unit_id' => 16]), $this->row(4, '2025', '8', ['unit_id' => 16])])->first();
        $this->assertSame(2, $card['unit_count']);
        $this->assertCount(2, $card['chart']['datasets']);
        $this->assertSame([3.0, 4.0], $card['chart']['datasets'][0]['data']);
        $this->assertSame([7.0, 8.0], $card['chart']['datasets'][1]['data']);
    }

    public function test_unknown_or_mixed_periods_and_text_are_not_drawn_as_numeric_trends(): void
    {
        $uncertain = $this->cards([$this->row(1, 'periode sumber tidak dinyatakan', '5')])->first();
        $this->assertNull($uncertain['chart']);
        $this->assertTrue($uncertain['uncertain_period']);
        $mixed = $this->cards([$this->row(1, '2025', '5'), $this->row(2, '2025/2026', '6')])->first();
        $this->assertNull($mixed['chart']);
        $this->assertTrue($mixed['mixed_periods']);
        $text = $this->cards([$this->row(1, '2024-01-01', 'A', ['indicator' => 'accreditation']), $this->row(2, '2025-01-01', 'UNGGUL', ['indicator' => 'accreditation'])])->first();
        $this->assertNull($text['chart']);
    }

    public function test_duplicate_period_uses_latest_observation_and_retains_validation_metadata(): void
    {
        $card = $this->cards([$this->row(8, '2025', '1', ['fetched_at' => '2026-01-01', 'validation_status' => 'approved']), $this->row(3, '2025', '9', ['fetched_at' => '2026-02-01']), $this->row(4, '2026', '0', ['fetched_at' => '2026-02-01'])])->first();
        $this->assertSame([9.0, 0.0], $card['chart']['datasets'][0]['data']);
        $this->assertSame(['pending', 'pending'], $card['chart']['datasets'][0]['validationStatuses']);
        $this->assertCount(2, $card['records']);
    }

    public function test_null_and_zero_are_distinct_and_academic_years_do_not_share_calendar_axis(): void
    {
        $card = $this->cards([$this->row(1, '2023/2024', '5', ['indicator' => 'new_students']), $this->row(2, '2024/2025', null, ['indicator' => 'new_students']), $this->row(3,'2025/2026','0',['indicator' => 'new_students'])])->first();
        $this->assertSame(['2023/2024', '2024/2025', '2025/2026'],$card['chart']['labels']);
        $this->assertSame([5.0, null, 0.0],$card['chart']['datasets'][0]['data']);
    }
}
