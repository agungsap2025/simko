@extends('layouts.app')
@section('content')
<div class="page-heading"><div><div class="eyebrow">DOKUMEN MUTU</div><h1>Repositori Dokumen</h1><p>Dokumen terkendali, riwayat versi terjaga.</p></div>@if($units->isNotEmpty())<button type="button" class="primary" x-data @click="$dispatch('open-modal',{id:'create-document'})">＋ Tambah Dokumen</button>@endif</div>
<section class="panel"><livewire:document-search/><form class="search"><input name="q" value="{{ request('q') }}" placeholder="Cari nama atau nomor dokumen" aria-label="Cari dokumen"><button>Cari</button></form></section>
@forelse($docs as $doc)
<section class="panel"><div class="document-heading"><div><span class="badge light">{{ $categories[$doc->document_category_id] }}</span><h2>{{ $doc->name }}</h2><p class="muted">{{ $doc->number }} @if($doc->related_document_id) · Dokumen terkait: {{ $related[$doc->related_document_id]??'Terbatas' }}@endif</p></div>
@if($units->has($doc->unit_id))<div class="actions" x-data><button type="button" @click="$dispatch('open-modal',{id:'edit-document-{{ $doc->id }}'})">Ubah Metadata</button><button type="button" class="primary" @click="$dispatch('open-modal',{id:'version-document-{{ $doc->id }}'})">＋ Tambah Versi</button></div>@endif</div>
<div class="table-wrap"><table><thead><tr><th>Versi / revisi</th><th>Status</th><th>Pengesahan / berlaku</th><th>Dokumen</th></tr></thead><tbody>@foreach($versions[$doc->id]??[] as $v)<tr><td>{{ $v->version }} / {{ $v->revision }}</td><td>{{ $v->status }}</td><td>{{ $v->approved_on??'—' }} / {{ $v->effective_on??'—' }}</td><td>@if($v->path)<a href="/dokumen/versi/{{ $v->id }}/unduh">Unduh</a>@endif @if($v->source_url)<a target="_blank" rel="noopener" href="{{ $v->source_url }}">Sumber ↗</a>@endif</td></tr>@endforeach</tbody></table></div></section>
@if($units->has($doc->unit_id))
@php($editModal='edit-document-'.$doc->id)
<x-modal :id="$editModal" title="Ubah Metadata Dokumen" :show="old('_modal')===$editModal">
<form method="post" action="/dokumen/{{ $doc->id }}">@csrf @method('put')<input type="hidden" name="_modal" value="{{ $editModal }}">
@php($metaValue=fn($field)=>old('_modal')===$editModal?old($field,$doc->$field):$doc->$field)
<label>Nomor dokumen<input name="number" value="{{ $metaValue('number') }}" required></label><label>Nama dokumen<input name="name" value="{{ $metaValue('name') }}" required></label>
<label>Kategori<select name="document_category_id">@foreach($categories as $id=>$name)<option value="{{ $id }}" @selected($id==$metaValue('document_category_id'))>{{ $name }}</option>@endforeach</select></label>
<label>Dokumen terkait<select name="related_document_id"><option value="">— Tidak ada —</option>@foreach($related as $id=>$name)@if($id!=$doc->id)<option value="{{ $id }}" @selected($id==$metaValue('related_document_id'))>{{ $name }}</option>@endif @endforeach</select></label>
<div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">Simpan Perubahan</button></div></form>
</x-modal>
@php($versionModal='version-document-'.$doc->id)
<x-modal :id="$versionModal" :title="'Tambah Versi — '.$doc->number" :show="old('_modal')===$versionModal">
<form enctype="multipart/form-data" method="post" action="/dokumen/{{ $doc->id }}/versi">@csrf<input type="hidden" name="_modal" value="{{ $versionModal }}">@include('documents.version-fields',['useOld'=>old('_modal')===$versionModal])<div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">Simpan Versi Baru</button></div></form>
</x-modal>
@endif
@empty<section class="panel empty">Belum ada dokumen.</section>@endforelse
{{ $docs->links() }}
@if($units->isNotEmpty())
<x-modal id="create-document" title="Tambah Dokumen Mutu" :show="old('_modal')==='create-document'">
<form enctype="multipart/form-data" method="post" action="/dokumen">@csrf<input type="hidden" name="_modal" value="create-document">
<label>Kategori<select name="document_category_id" required>@foreach($categories as $id=>$name)<option value="{{ $id }}" @selected(old('_modal')==='create-document'&&old('document_category_id')==$id)>{{ $name }}</option>@endforeach</select></label>
<label>Unit<select name="unit_id" required>@foreach($units as $id=>$name)<option value="{{ $id }}" @selected(old('_modal')==='create-document'&&old('unit_id')==$id)>{{ $name }}</option>@endforeach</select></label>
<label>Nomor dokumen<input name="number" value="{{ old('_modal')==='create-document'?old('number'):'' }}" required></label><label>Nama dokumen<input name="name" value="{{ old('_modal')==='create-document'?old('name'):'' }}" required></label>
<label>Dokumen terkait (SOP / formulir)<select name="related_document_id"><option value="">— Tidak ada —</option>@foreach($related as $id=>$name)<option value="{{ $id }}" @selected(old('_modal')==='create-document'&&old('related_document_id')==$id)>{{ $name }}</option>@endforeach</select></label>
@include('documents.version-fields',['useOld'=>old('_modal')==='create-document'])
<div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">Simpan Dokumen</button></div></form>
</x-modal>
@endif
@endsection
