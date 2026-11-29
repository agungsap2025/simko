@props(['id','title','show'=>false,'clearEdit'=>false])
<dialog id="{{ $id }}" class="data-modal" aria-labelledby="{{ $id }}-title"
 x-data x-init="if(@js($show)){ $el.showModal(); document.documentElement.classList.add('has-data-modal') }"
 @open-modal.window="if($event.detail.id===@js($id) && !$el.open){ $el.showModal(); document.documentElement.classList.add('has-data-modal') }"
 @close="document.documentElement.classList.remove('has-data-modal'); if(@js($clearEdit)){ const url=new URL(window.location.href); url.searchParams.delete('edit'); window.history.replaceState({},'',url) }"
 @click="if($event.target===$el)$el.close()">
 <div class="data-modal-content">
 <div class="data-modal-header"><div><div class="eyebrow">PENGELOLAAN DATA</div><h2 id="{{ $id }}-title">{{ $title }}</h2></div><button type="button" class="modal-close" @click="$el.closest('dialog').close()" aria-label="Tutup modal">✕</button></div>
 <div class="data-modal-body">@if($show && $errors->any())<div class="error" role="alert"><strong>Periksa kembali data yang diisi.</strong><ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endif{{ $slot }}</div>
 </div>
</dialog>
