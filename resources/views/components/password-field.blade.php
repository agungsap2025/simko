@props(['name','label','required'=>false,'new'=>false,'id'=>null,'describedBy'=>'password-policy'])
@php($inputId=$id??$name)
<div class="password-control" x-data="{visible:false}">
 <label for="{{ $inputId }}">{{ $label }}</label>
 <div class="password-input"><input id="{{ $inputId }}" name="{{ $name }}" type="password" :type="visible ? 'text' : 'password'" autocomplete="{{ $new ? 'new-password' : 'current-password' }}" @required($required) @if($new) minlength="14" maxlength="72" aria-describedby="{{ $describedBy }}" @endif @error($name) aria-invalid="true" @enderror>
 <button type="button" @click="visible=!visible" :aria-pressed="visible" aria-controls="{{ $inputId }}" :aria-label="(visible?'Sembunyikan':'Tampilkan')+' {{ strtolower($label) }}'" x-text="visible?'Sembunyikan':'Tampilkan'">Tampilkan</button></div>
 @error($name)<p class="field-error">{{ $message }}</p>@enderror
</div>
