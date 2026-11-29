@props(['name'])
<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
@case('dashboard')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@case('organization')<rect x="9" y="2" width="6" height="5" rx="1"/><path d="M12 7v5M5 12h14M5 12v4m14-4v4"/><rect x="2" y="16" width="6" height="5" rx="1"/><rect x="16" y="16" width="6" height="5" rx="1"/>@break
@case('documents')<path d="M6 2h8l4 4v16H6zM14 2v5h4M9 12h6m-6 4h6"/>@break
@case('integration')<path d="M8 3H3v5m0-5 7 7m6 11h5v-5m0 5-7-7M3 16v5h5m-5 0 7-7M16 3h5v5m0-5-7 7"/>@break
@case('administration')<circle cx="12" cy="8" r="4"/><path d="M4 22v-2a8 8 0 0 1 16 0v2"/>@break
@default<path d="m9 5 7 7-7 7"/>
@endswitch</svg>
