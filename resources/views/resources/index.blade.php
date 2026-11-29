@extends('layouts.app')
@section('content')
@php($impersonation=app(\App\Modules\Core\Impersonation::class))
@php($createId='create-'.$resource)
@php($editId=$edit?'edit-'.$resource.'-'.$edit->id:null)
@php($activeModal=old('_modal', $editId))
<div class="page-heading"><div><div class="eyebrow">PENGELOLAAN MASTER</div><h1>{{ $def[0] }}</h1><p>Kelola informasi sesuai cakupan hak akses Anda.</p></div>
 <div class="actions">@if($resource==='pengguna')<a class="button" href="/penugasan">Atur Penugasan Unit</a>@endif<button type="button" class="primary" x-data @click="$dispatch('open-modal',{id:@js($createId)})">＋ Tambah Data</button></div>
</div>
<section class="panel">
 <form class="search"><input name="q" value="{{ request('q') }}" placeholder="Cari data…" aria-label="Cari {{ $def[0] }}">@if(request('section'))<input type="hidden" name="section" value="{{ request('section') }}">@endif<button>Cari</button></form>
 <div class="table-wrap"><table><thead><tr>@foreach($def[4] as $field=>$label)@if(!in_array($field,['password','profile','duties','authority','description','permissions']))<th>{{ $label }}</th>@endif @endforeach @if(in_array($resource,['jenis-unit','unit','jabatan','pejabat']))<th>Dokumen SOTK</th>@endif<th>Aksi</th></tr></thead>
 <tbody>@forelse($items as $item)<tr>@foreach($def[4] as $field=>$label)@if(!in_array($field,['password','profile','duties','authority','description','permissions']))<td>{{ isset($options[$field])?($options[$field][$item->$field]??'—'):(is_bool($item->$field)?($item->$field?'Aktif':'Nonaktif'):$item->$field) }}</td>@endif @endforeach
 @if($resource==='jenis-unit')<td><x-sotk-links :type="$item"/></td>@elseif($resource==='unit')<td><x-sotk-links :unit="$item"/></td>@elseif($resource==='jabatan')<td><x-position-sotk :position="$item"/></td>@elseif($resource==='pejabat')<td><x-position-sotk :position="$item->position" :unit="$item->unit"/></td>@endif
 <td>@if($resource==='pengguna')
@if(!session()->has('impersonation')&&$impersonation->canTarget(auth()->user(),$item))<form method="post" action="{{ route('impersonation.start',$item->id) }}">@csrf<button type="submit" class="button impersonate-button">Masuk sebagai</button></form>
@else<button type="button" class="button impersonate-button" disabled title="{{ session()->has('impersonation')?'Kembali ke administrator terlebih dahulu':(!$item->active?'Akun nonaktif':($item->id===auth()->id()?'Akun Anda sendiri':'Hak impersonasi tidak tersedia untuk akun ini')) }}">Masuk sebagai</button>@endif
@endif<a href="{{ route('resources.index',array_merge([$resource],request()->except(['edit']),['edit'=>$item->id])) }}">Ubah</a>@unless(in_array($resource,['pengguna','sumber']))<form method="post" action="{{ route('resources.delete',[$resource,$item->id]) }}" x-data @submit="if(!confirm(@js(in_array($resource,['jenis-unit','jabatan'])?'Hapus data dari daftar aktif? Riwayat dan PDF SOTK tetap diarsipkan.':'Hapus data ini?'))) $event.preventDefault()">@csrf @method('delete')<button class="link danger">Hapus</button></form>@endunless</td></tr>
 @empty<tr><td colspan="20">Belum ada data.</td></tr>@endforelse</tbody></table></div>{{ $items->links() }}
</section>
<x-modal :id="$createId" :title="'Tambah '.$def[0]" :show="$activeModal===$createId">
 @include('resources.form',['record'=>null,'modalId'=>$createId,'useOld'=>old('_modal')===$createId])
</x-modal>
@if($edit)<x-modal :id="$editId" :title="'Ubah '.$def[0]" :show="$activeModal===$editId" :clear-edit="true">
 @include('resources.form',['record'=>$edit,'modalId'=>$editId,'useOld'=>old('_modal')===$editId])
</x-modal>@endif
@endsection
