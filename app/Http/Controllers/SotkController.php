<?php

namespace App\Http\Controllers;

use App\Modules\Core\Access;
use App\Modules\Organization\Models\Unit;
use App\Modules\Organization\Models\UnitType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SotkController extends Controller
{
    public function unit(Request $r, int $unit, ?int $document = null)
    {
        $unit = Unit::with('type')->findOrFail($unit);
        $access = app(Access::class);
        abort_unless(collect(['organization.view', 'organization.manage', 'dashboard.view'])->contains(fn ($permission) => $access->can($r->user(), $permission, $unit->id)), 403);

        return $this->respond($r, $unit->type, $document);
    }

    public function type(Request $r, int $type, ?int $document = null)
    {
        abort_unless(app(Access::class)->global($r->user(), 'organization.manage'), 403);

        return $this->respond($r, UnitType::withTrashed()->findOrFail($type), $document);
    }

    private function respond(Request $r, UnitType $type, ?int $document)
    {
        $file = $type->sotkDocuments()->when($document, fn ($q) => $q->whereKey($document))->latest('id')->firstOrFail();
        abort_unless(Storage::disk('local')->exists($file->path), 404, 'Berkas SOTK tidak ditemukan.');
        $name = 'SOTK-'.(Str::slug($type->name) ?: 'jenis-unit').'-'.$file->id.'.pdf';

        return Storage::disk('local')->response($file->path, $name, ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], $r->boolean('download') ? 'attachment' : 'inline');
    }
}
