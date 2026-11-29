@extends('layouts.app')
@section('content')
<div class="page-heading"><div><div class="eyebrow">ADMINISTRASI</div><h1>Penugasan Role & Unit</h1><p>Kelola hak akses pengguna berdasarkan role dan unit kerja.</p></div><button type="button" class="primary" x-data @click="$dispatch('open-modal',{id:'create-membership'})">＋ Tambah Penugasan</button></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Pengguna</th><th>Role</th><th>Unit</th><th>Aksi</th></tr></thead><tbody>@forelse($grants as $g)<tr><td>{{ $g->user }}</td><td>{{ $g->role }}</td><td>{{ $g->unit }}</td><td><form method="post" action="/penugasan/{{ $g->id }}">@csrf @method('delete')<button class="link danger">Cabut</button></form></td></tr>@empty<tr><td colspan="4">Belum ada penugasan.</td></tr>@endforelse</tbody></table></div></section>
<x-modal id="create-membership" title="Tambah Penugasan Role & Unit" :show="old('_modal')==='create-membership'">
<form method="post" action="/penugasan">@csrf<input type="hidden" name="_modal" value="create-membership">
@foreach(['user_id'=>['Pengguna',$users],'role_id'=>['Role',$roles],'unit_id'=>['Unit',$units]] as $key=>[$label,$options])<label>{{ $label }}<select name="{{ $key }}" required><option value="">— Pilih —</option>@foreach($options as $o)<option value="{{ $o->id }}" @selected(old($key)==$o->id)>{{ $o->name }}</option>@endforeach</select></label>@endforeach
<p class="muted">Akses unit mencakup seluruh turunannya sesuai izin role. Role global menjangkau semua unit.</p><div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">Simpan Penugasan</button></div></form>
</x-modal>
@endsection
