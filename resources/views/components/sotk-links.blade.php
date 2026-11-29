@props(['unit'=>null,'type'=>null])
@php($sotkType=$type??$unit?->type)
@php($sotk=$sotkType?->latestSotk)
@if($sotk)
<span class="sotk-links"><a href="{{ $unit?route('units.sotk',[$unit->id]):route('unit-types.sotk',[$sotkType->id]) }}" target="_blank" rel="noopener" aria-label="Lihat SOTK {{ $unit?->name??$sotkType->name }}">Lihat SOTK ↗</a><a href="{{ $unit?route('units.sotk',[$unit->id,'download'=>1]):route('unit-types.sotk',[$sotkType->id,'download'=>1]) }}" aria-label="Unduh SOTK {{ $unit?->name??$sotkType->name }}">Unduh PDF</a></span>
@else<span class="muted">SOTK belum diunggah</span>@endif
