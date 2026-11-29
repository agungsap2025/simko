@php($value=fn($field,$default=null)=>$useOld?old($field,$record?->$field??$default):($record?->$field??$default))
<form method="post" @if($resource==='pejabat') x-data="{selectedUnit:@js((string)$value('unit_id','')),selectedPosition:@js((string)$value('position_id','')),unitTypes:@js($unitTypeMap),positionTypes:@js($positionTypeMap),compatible(id){return this.selectedUnit && this.positionTypes[id]!=null && String(this.positionTypes[id])===String(this.unitTypes[this.selectedUnit])}}" @endif @if(in_array($resource,['jenis-unit','jabatan'])) enctype="multipart/form-data" @endif action="{{ $record?route('resources.update',[$resource,$record->id]):route('resources.store',$resource) }}">
@csrf @if($record)@method('put')@endif
<input type="hidden" name="_modal" value="{{ $modalId }}">
@if($resource==='pengaturan')<p class="password-policy">Kunci app_name mengubah nama aplikasi; institution_name mengubah identitas institusi pada header.</p>@endif
@if($resource==='pengguna')<p class="password-policy" id="{{ $modalId }}-password-policy">Password minimal 14 karakter dan maksimal 72 byte. Kosongkan saat mengubah pengguna jika password tetap.</p>@endif
@foreach($def[4] as $field=>$label)
 @if($field==='password')<x-password-field name="password" label="Password baru" :new="true" :id="$modalId.'-password'" :described-by="$modalId.'-password-policy'"/>
 @elseif($field==='permissions')<fieldset class="permission-fieldset"><legend>{{ $label }}</legend><div class="permission-list">@foreach(array_merge(['*'],\App\Modules\Core\Access::permissions()) as $perm)<label class="check"><input type="checkbox" name="permissions[]" value="{{ $perm }}" @checked(in_array($perm,$value('permissions',[])))>{{ $perm }}</label>@endforeach</div></fieldset>
 @else<label>{{ $label }}
  @if($resource==='unit'&&$field==='parent_id'&&$record&&!app(\App\Modules\Core\Access::class)->global(auth()->user(),'organization.manage'))<input type="hidden" name="parent_id" value="{{ $record->parent_id }}"><input type="text" value="{{ $record->parent?->name??'Tidak memiliki unit induk' }}" readonly aria-readonly="true"><small class="muted">Perubahan unit induk memerlukan administrator.</small>
  @elseif(isset($options[$field]))<select name="{{ $field }}" @if($resource==='pejabat'&&$field==='unit_id') x-model="selectedUnit" @change="if(!compatible(selectedPosition)) selectedPosition=''" @elseif($resource==='pejabat'&&$field==='position_id') x-model="selectedPosition" @endif><option value="">— Pilih —</option>@foreach($options[$field] as $id=>$name)<option value="{{ $id }}" @if($resource==='pejabat'&&$field==='position_id') :disabled="!compatible(@js((string)$id))" :hidden="!compatible(@js((string)$id))" @endif @selected($value($field)==$id)>{{ $name }}</option>@endforeach</select>
  @elseif(in_array($field,['active','global_access','scheduled','permission_confirmed','extraction_validated']))<select name="{{ $field }}"><option value="0">Tidak</option><option value="1" @selected($value($field,$field==='active'))>Ya</option></select>
  @elseif(in_array($field,['profile','duties','authority','description','value']))<textarea name="{{ $field }}" rows="4">{{ $value($field) }}</textarea>
  @else<input name="{{ $field }}" type="{{ str_ends_with($field,'_on')?'date':($field==='email'?'email':'text') }}" value="{{ $value($field) }}">
  @endif
 </label>@endif
@endforeach
@if(in_array($resource,['jenis-unit','jabatan']))
@php($ownerRoute=$resource==='jabatan'?'positions.sotk':'unit-types.sotk')
<fieldset class="sotk-upload"><legend>Dokumen SOTK</legend><p class="muted">{{ $resource==='jabatan'?'PDF SOTK jabatan tersedia pada unit kerja dengan jenis yang sesuai, mengikuti hak akses pengguna.':'PDF ini tersedia pada setiap unit kerja dengan jenis ini, mengikuti hak akses pengguna.' }}</p>
@if($record?->latestSotk)<p>Dokumen saat ini: {{ $record->latestSotk->original_name }}</p><div class="actions"><a href="{{ route($ownerRoute,[$record->id]) }}" target="_blank" rel="noopener">Lihat PDF ↗</a><a href="{{ route($ownerRoute,[$record->id,'download'=>1]) }}">Unduh PDF</a></div>@endif
<label>Unggah PDF SOTK (opsional, maksimal 20 MB)<input type="file" name="sotk_file" accept="application/pdf,.pdf"></label><p class="muted">Kosongkan untuk mempertahankan dokumen saat ini. Unggahan baru menjadi versi terbaru; versi sebelumnya tetap disimpan. Pilih ulang berkas jika validasi gagal.</p>
@if($record&&$resource==='jabatan'&&$record->latestSotk)<details><summary>Riwayat unggahan SOTK jabatan</summary><ul>@foreach($record->sotkDocuments()->latest('id')->get() as $document)<li>{{ $document->created_at->format('d/m/Y H:i') }} · {{ $document->original_name }} · <a href="{{ route('positions.sotk',[$record->id,$document->id]) }}" target="_blank" rel="noopener">Lihat</a> · <a href="{{ route('positions.sotk',[$record->id,$document->id,'download'=>1]) }}">Unduh</a></li>@endforeach</ul></details>@endif
@error('sotk_file')<p class="field-error">{{ $message }}</p>@enderror
</fieldset>
@endif
@if($resource==='pejabat')<p class="muted">Pilih unit kerja terlebih dahulu. Hanya jabatan dengan Jenis Unit yang sama yang dapat ditempatkan. Jabatan lama tanpa pemetaan perlu dilengkapi pengelola melalui menu Jabatan.</p>@endif
<div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">{{ $record?'Simpan Perubahan':'Simpan Data' }}</button></div>
</form>
