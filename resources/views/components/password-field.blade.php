@props(['name','label','required'=>false,'new'=>false])
<div class="password-control" x-data="{visible:false}">
 <label for="{{ $name }}">{{ $label }}</label>
 <div class="password-input"><input id="{{ $name }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" autocomplete="{{ $new ? 'new-password' : 'current-password' }}" @required($required) @if($new) minlength="14" maxlength="72" aria-describedby="password-policy" @endif @error($name) aria-invalid="true" @enderror>
 <button type="button" @click="visible=!visible" :aria-pressed="visible" aria-controls="{{ $name }}" :aria-label="(visible?'Sembunyikan':'Tampilkan')+' {{ strtolower($label) }}'" x-text="visible?'Sembunyikan':'Tampilkan'">Tampilkan</button></div>
 @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
