@props(['position','unit'=>null])
@if($position?->latestSotk)
<span class="sotk-links"><a href="{{ $unit?route('units.position-sotk',[$unit->id,$position->id]):route('positions.sotk',[$position->id]) }}" target="_blank" rel="noopener">Lihat SOTK ↗</a><a href="{{ $unit?route('units.position-sotk',[$unit->id,$position->id,'download'=>1]):route('positions.sotk',[$position->id,'download'=>1]) }}">Unduh PDF</a></span>
@else<span class="muted">SOTK jabatan belum diunggah</span>@endif
