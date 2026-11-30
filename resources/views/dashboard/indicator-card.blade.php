@php($displayPeriod=\App\Modules\Dashboard\IndicatorCards::displayPeriod($card['latest']->period))
@php($hasPeriods=$card['records']->contains(fn($row)=>\App\Modules\Dashboard\IndicatorCards::displayPeriod($row->period)!=='—'))
<article class="indicator-card" data-indicator="{{ $card['indicator'] }}">
 <header class="indicator-card-header"><div><span class="indicator-eyebrow">{{ $card['chart']?'TREN ANTARPERIODE':'INFORMASI INDIKATOR' }}</span><h3>{{ $card['label'] }}</h3></div></header>
 <div class="indicator-value-row {{ $card['unit_count']===1&&$card['latest']->value!==null&&!is_numeric($card['latest']->value)?'is-text':'' }}">
 @if($card['unit_count']===1)<strong class="indicator-value">{{ $card['latest']->value??'Data belum tersedia' }}</strong><span class="indicator-measure">{{ $card['latest']->value!==null?$card['measure']:'' }}</span>
 @else<strong class="indicator-value">{{ $card['unit_count'] }}</strong><span class="indicator-measure">unit · ditampilkan terpisah</span>@endif
 </div>
 @if($card['unit_count']===1 && $displayPeriod!=='—')<p class="indicator-period">Periode {{ $displayPeriod }}</p>@elseif($card['unit_count']>1 && $hasPeriods)<p class="indicator-period">{{ $card['period_count'] }} periode tersedia</p>@endif
 @if($card['chart'])<div class="indicator-chart"><canvas data-simko-chart='@json($card["chart"])' data-chart-type="line" data-chart-measure="{{ $card['measure'] }}" role="img" aria-label="Grafik tren {{ $card['label'] }}. Rincian tersedia pada tabel data."></canvas></div>@endif
 <details class="indicator-data" @if(!$card['chart']&&$card['records']->count()>1) open @endif><summary>Tabel data <span>{{ $card['records']->count() }} rekaman</span></summary><div class="table-wrap"><table><caption class="sr-only">Data {{ $card['label'] }} menurut periode dan unit</caption><thead><tr>@if($hasPeriods)<th>Periode</th>@endif@if($card['unit_count']>1)<th>Unit</th>@endif<th>Nilai</th></tr></thead><tbody>
 @foreach($card['records'] as $row)<tr>@if($hasPeriods)<td>{{ ($period=\App\Modules\Dashboard\IndicatorCards::displayPeriod($row->period))==='—'?'':$period }}</td>@endif@if($card['unit_count']>1)<td>{{ $units->firstWhere('id',$row->unit_id)?->name }}</td>@endif<td><strong>{{ $row->value??'Data belum tersedia' }}</strong> @if($row->value!==null)<small>{{ $row->measure }}</small>@endif</td></tr>@endforeach
 </tbody></table></div></details>

</article>
