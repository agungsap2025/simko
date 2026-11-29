<?php
namespace App\Modules\Core;
use App\Models\User;
class Navigation {
 public function groups(User $user):array {
  $access=app(Access::class);$groups=[];
  $add=function(string $key,string $label,string $icon,array $items)use(&$groups){if($items)$groups[]=['key'=>$key,'label'=>$label,'icon'=>$icon,'items'=>$items,'active'=>collect($items)->contains('active',true)];};
  $link=fn($label,$url,$active)=>compact('label','url','active');
  if($access->can($user,'dashboard.view'))$add('dashboard','Dashboard','dashboard',[$link('Ringkasan Kinerja','/',request()->is('/'))]);
  $organization=[];if($access->can($user,'organization.view'))$organization[]=$link('Struktur Organisasi','/organisasi',request()->is('organisasi'));
  foreach(['unit','jenis-unit','jabatan','pejabat'] as $key){$def=ResourceCatalog::get($key);if($def[3]?$access->global($user,$def[2]):$access->can($user,$def[2]))$organization[]=$link($def[0],'/master/'.$key,request()->is('master/'.$key)&&!request()->has('section'));}
  if($access->can($user,'organization.manage'))$organization[]=$link('Tugas dan Fungsi','/master/unit?section=tugas',request()->is('master/unit')&&request('section')==='tugas');
  $add('organization','Organisasi','organization',$organization);
  $documents=[];if($access->can($user,'documents.view'))$documents[]=$link('Repositori Dokumen','/dokumen',request()->is('dokumen*'));
  $def=ResourceCatalog::get('kategori');if($access->global($user,$def[2]))$documents[]=$link('Kategori Dokumen','/master/kategori',request()->is('master/kategori'));
  $add('documents','Dokumen Mutu','documents',$documents);
  $integration=[];foreach(['sumber','pemetaan'] as $key){$def=ResourceCatalog::get($key);if($def[3]?$access->global($user,$def[2]):$access->can($user,$def[2]))$integration[]=$link($def[0],'/master/'.$key,request()->is('master/'.$key));}
  if($access->can($user,'integration.view')){$integration[]=$link('SIMANTUKU','/integrasi',request()->is('integrasi')&&!request()->has('tab'));$integration[]=$link('Riwayat Sinkronisasi','/integrasi?tab=riwayat#riwayat',request()->is('integrasi')&&request('tab')==='riwayat');}
  $add('integration','Integrasi Data','integration',$integration);
  $admin=[];foreach(['pengguna','role','periode','pengaturan'] as $key){$def=ResourceCatalog::get($key);if($access->global($user,$def[2]))$admin[]=$link($def[0],'/master/'.$key,request()->is('master/'.$key));}
  if($access->global($user,'administration.manage'))$admin[]=$link('Penugasan Hak Akses','/penugasan',request()->is('penugasan'));
  if($access->can($user,'audit.view'))$admin[]=$link('Audit Log','/audit',request()->is('audit'));
  $add('administration','Administrasi','administration',$admin);return $groups;
 }
}
