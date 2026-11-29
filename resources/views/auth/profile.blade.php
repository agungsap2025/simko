@extends('layouts.app')
@section('content')
<div class="page-heading"><div><div class="eyebrow">AKUN SAYA</div><h1>Profil Pengguna</h1><p>Kelola identitas dan keamanan akun Anda.</p></div></div>
@if(session()->has('impersonation'))<section class="panel narrow"><h2>Identitas pengguna</h2><p>{{ auth()->user()->name }}</p><p>{{ auth()->user()->email }}</p><div class="notice">Profil dan password tidak dapat diubah selama impersonasi. Gunakan tombol Kembali ke Administrator untuk mengakhiri sesi.</div></section>@else
<section class="panel narrow"><form method="post" action="/profil">@csrf @method('put')
<h2>Identitas pengguna</h2>
<label>Nama<input name="name" value="{{ old('name',auth()->user()->name) }}" required autocomplete="name"></label>
<label>Email<input type="email" name="email" value="{{ old('email',auth()->user()->email) }}" required autocomplete="username"></label>
<h2 class="mt">Ubah password</h2>
<div id="password-policy" class="password-policy"><strong>Ketentuan password</strong><ul><li>Minimal 14 karakter dan maksimal 72 karakter / byte.</li><li>Harus berbeda dari password saat ini; konfirmasi harus sama.</li><li>Gunakan kombinasi kata yang panjang dan sulit ditebak. Karakter Unicode dapat memakai lebih dari satu byte.</li></ul><p>Kosongkan password baru dan konfirmasinya jika hanya mengubah profil. Password saat ini tetap diperlukan untuk verifikasi.</p></div>
<x-password-field name="current_password" label="Password saat ini" :required="true"/>
<x-password-field name="password" label="Password baru (opsional)" :new="true"/>
<x-password-field name="password_confirmation" label="Konfirmasi password baru" :new="true"/>
<button class="primary">Simpan perubahan</button>
</form></section>@endif
@endsection
