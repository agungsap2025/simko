<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>{{ $title ?? $branding['app_name'] }} · FTUP</title>@vite(['resources/css/app.css','resources/js/app.js'])@livewireStyles</head>
<body>
@php($navigation=app(\App\Modules\Core\Navigation::class)->groups(auth()->user()))
@php($activeGroup=collect($navigation)->firstWhere('active',true)['key']??'')
<div class="shell" x-data="{menu:false,collapsed:false,open:@js($activeGroup), init(){try{this.collapsed=localStorage.getItem('simko-sidebar-collapsed')==='true'}catch(e){}}, toggleSize(){this.collapsed=!this.collapsed;this.menu=false;try{localStorage.setItem('simko-sidebar-collapsed',String(this.collapsed))}catch(e){}}, toggleGroup(key){if(this.collapsed&&window.innerWidth>750){this.collapsed=false;try{localStorage.setItem('simko-sidebar-collapsed','false')}catch(e){}this.open=key;return;}this.open=this.open===key?'':key}}" :class="{'sidebar-collapsed':collapsed,'mobile-menu-open':menu}" @keydown.escape.window="menu=false">
<button class="sidebar-overlay" x-show="menu" x-cloak @click="menu=false" aria-label="Tutup navigasi"></button>
<aside id="simko-sidebar" :class="menu?'is-open':''" aria-label="Navigasi utama">
 <a class="brand" href="/" title="SIMKO"><b class="brand-symbol">S</b><span class="sidebar-label">{{ $branding['app_name'] }}<small>Manajemen Kinerja Organisasi</small></span></a>
 <div class="institution sidebar-label">FAKULTAS TEKNIK<br>Universitas Pancasila</div>
 <button class="sidebar-resize" @click="toggleSize()" :aria-label="collapsed?'Perbesar sidebar':'Perkecil sidebar'" :title="collapsed?'Perbesar sidebar':'Perkecil sidebar'" :aria-expanded="!collapsed"><svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 4H4v16h5M14 8l-4 4 4 4m-4-4h11"/></svg><span class="sidebar-label">Perkecil sidebar</span></button>
 <nav class="sidebar-scroll">
 @foreach($navigation as $group)
 <div class="nav-group {{ $group['active']?'is-active':'' }}">
 @if($group['key']==='dashboard')
 <a class="nav-parent {{ $group['active']?'active':'' }}" href="/" title="Dashboard" @if($group['active']) aria-current="page" @endif><x-nav-icon name="dashboard"/><span class="sidebar-label">Dashboard</span></a>
 @else
 <button class="nav-parent" @click="toggleGroup('{{ $group['key'] }}')" :aria-expanded="open==='{{ $group['key'] }}'" aria-controls="submenu-{{ $group['key'] }}" title="{{ $group['label'] }}"><x-nav-icon :name="$group['icon']"/><span class="sidebar-label">{{ $group['label'] }}</span><svg class="nav-chevron sidebar-label" :class="open==='{{ $group['key'] }}'?'rotated':''" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 7 5 5 5-5"/></svg></button>
 <div id="submenu-{{ $group['key'] }}" class="nav-submenu" x-show="open==='{{ $group['key'] }}'" x-cloak>
 @foreach($group['items'] as $item)<a href="{{ $item['url'] }}" class="{{ $item['active']?'active':'' }}" @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>@endforeach
 </div>
 @endif
 </div>
 @endforeach
 </nav>
 <div class="sidebar-footer"><span class="sidebar-label">v0.1.0-alpha · Asia/Jakarta</span><span class="compact-version" title="SIMKO v0.1.0-alpha">α</span></div>
</aside>
<div class="workspace"><header><button class="mobile" @click="menu=!menu" :aria-expanded="menu" aria-controls="simko-sidebar" aria-label="Buka navigasi">☰</button><div><strong>Sistem Informasi Manajemen Kinerja Organisasi</strong><small>@hasSection('header-unit')@yield('header-unit')@else{{ $branding['institution_name'] }}@endif</small></div><div class="account"><a href="/profil" @if(request()->is('profil')) aria-current="page" @endif>{{ auth()->user()->name }}</a><form method="post" action="/logout">@csrf<button class="link">{{ session()->has('impersonation')?'Keluar dari impersonasi':'Keluar' }}</button></form></div></header>
@if(session()->has('impersonation'))<div class="impersonation-banner" role="status"><div><strong>Mode impersonasi aktif</strong><span>Anda masuk sebagai {{ auth()->user()->name }} ({{ auth()->user()->email }}). Hak akses mengikuti akun ini.</span></div><form method="post" action="{{ route('impersonation.stop') }}">@csrf<button type="submit">Kembali ke Administrator</button></form></div>@endif
<main>@if(session('status'))<div class="notice" role="status" aria-live="polite">{{ session('status') }}</div>@endif
@if($errors->any())<div class="error" role="alert"><strong>Perubahan belum berhasil disimpan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif @yield('content')</main>
<footer>SIMKO · Data terukur, tata kelola berkelanjutan</footer></div></div>@livewireScripts</body></html>
