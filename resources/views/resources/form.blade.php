@php($value=fn($field,$default=null)=>$useOld?old($field,$record?->$field??$default):($record?->$field??$default))
<form method="post" action="{{ $record?route('resources.update',[$resource,$record->id]):route('resources.store',$resource) }}">
@csrf @if($record)@method('put')@endif
<input type="hidden" name="_modal" value="{{ $modalId }}">
@if($resource==='pengaturan')<p class="password-policy">Kunci app_name mengubah nama aplikasi; institution_name mengubah identitas institusi pada header.</p>@endif
@if($resource==='pengguna')<p class="password-policy" id="{{ $modalId }}-password-policy">Password minimal 14 karakter dan maksimal 72 byte. Kosongkan saat mengubah pengguna jika password tetap.</p>@endif
@foreach($def[4] as $field=>$label)
 @if($field==='password')<x-password-field name="password" label="Password baru" :new="true" :id="$modalId.'-password'" :described-by="$modalId.'-password-policy'"/>
 @elseif($field==='permissions')<fieldset class="permission-fieldset"><legend>{{ $label }}</legend><div class="permission-list">@foreach(array_merge(['*'],\App\Modules\Core\Access::permissions()) as $perm)<label class="check"><input type="checkbox" name="permissions[]" value="{{ $perm }}" @checked(in_array($perm,$value('permissions',[])))>{{ $perm }}</label>@endforeach</div></fieldset>
 @else<label>{{ $label }}
  @if(isset($options[$field]))<select name="{{ $field }}"><option value="">— Pilih —</option>@foreach($options[$field] as $id=>$name)<option value="{{ $id }}" @selected($value($field)==$id)>{{ $name }}</option>@endforeach</select>
  @elseif(in_array($field,['active','global_access','scheduled','permission_confirmed','extraction_validated']))<select name="{{ $field }}"><option value="0">Tidak</option><option value="1" @selected($value($field,$field==='active'))>Ya</option></select>
  @elseif(in_array($field,['profile','duties','authority','description','value']))<textarea name="{{ $field }}" rows="4">{{ $value($field) }}</textarea>
  @else<input name="{{ $field }}" type="{{ str_ends_with($field,'_on')?'date':($field==='email'?'email':'text') }}" value="{{ $value($field) }}">
  @endif
 </label>@endif
@endforeach
<div class="modal-actions"><button type="button" @click="$el.closest('dialog').close()">Batal</button><button class="primary">{{ $record?'Simpan Perubahan':'Simpan Data' }}</button></div>
</form>
