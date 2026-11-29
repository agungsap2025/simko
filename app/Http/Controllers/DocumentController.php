<?php

namespace App\Http\Controllers;

use App\Modules\Core\Access;
use App\Modules\Core\Audit;
use App\Modules\Organization\Models\Unit;
use App\Modules\QualityDocument\Models\DocumentCategory;
use App\Modules\QualityDocument\Models\DocumentVersion;
use App\Modules\QualityDocument\Models\QualityDocument;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $r)
    {
        $ids = app(Access::class)->allowedUnits($r->user(), 'documents.view');
        abort_unless($ids, 403);
        $docs = QualityDocument::whereIn('unit_id', $ids)->when($r->q, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$r->q.'%')->orWhere('number', 'like', '%'.$r->q.'%')))->latest()->paginate(20)->withQueryString();
        $versions = DocumentVersion::whereIn('quality_document_id', $docs->pluck('id'))->orderByDesc('id')->get()->groupBy('quality_document_id');
        $categories = DocumentCategory::pluck('name', 'id');
        $units = Unit::whereIn('id', app(Access::class)->allowedUnits($r->user(), 'documents.manage'))->pluck('name', 'id');
        $related = QualityDocument::whereIn('unit_id', $ids)->pluck('name', 'id');

        return view('documents.index', compact('docs', 'versions', 'categories', 'units', 'related'));
    }

    public function store(Request $r, ?int $id = null)
    {
        $doc = $id ? QualityDocument::findOrFail($id) : null;
        if ($doc) {
            abort_unless(app(Access::class)->can($r->user(), 'documents.manage', $doc->unit_id), 403);
        }$rules = ['version' => 'required|string|max:40', 'revision' => 'required|integer|min:0|max:9999', 'approved_on' => 'nullable|date', 'effective_on' => 'nullable|date', 'status' => 'required|in:draft,approved,obsolete', 'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,png,jpg|max:20480', 'source_url' => 'nullable|url:http,https|max:255'];
        if (! $doc) {
            $rules += ['unit_id' => 'required|exists:units,id', 'document_category_id' => 'required|exists:document_categories,id', 'number' => 'required|string|max:100|unique:quality_documents,number', 'name' => 'required|string|max:255', 'related_document_id' => 'nullable|exists:quality_documents,id'];
        }$d = $r->validate($rules);
        if(!empty($d['effective_on'])&&!empty($d['approved_on'])&&$d['effective_on']<$d['approved_on'])return back()->withErrors(['effective_on'=>'Tanggal keberlakuan tidak boleh mendahului pengesahan.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        $unit = $doc?->unit_id ?? (int) $d['unit_id'];
        abort_unless(app(Access::class)->can($r->user(), 'documents.manage', $unit), 403);
        if (! empty($d['related_document_id'])) {
            $related = QualityDocument::findOrFail($d['related_document_id']);
            abort_unless(app(Access::class)->can($r->user(), 'documents.view', $related->unit_id), 403);
        }
        if (! $r->hasFile('file') && empty($d['source_url'])) {
            return back()->withErrors(['file' => 'Unggah dokumen atau isi URL sumber.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        }if ($d['status'] === 'approved' && empty($d['approved_on'])) {
            return back()->withErrors(['approved_on' => 'Tanggal pengesahan wajib untuk dokumen disahkan.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
        }
        $path = null;
        try {
            if ($r->hasFile('file')) {
                $path = $r->file('file')->store('quality-documents', 'local');
            }DB::transaction(function () use ($doc, $d, $r, $path) {
                $doc ??= QualityDocument::create(array_intersect_key($d, array_flip(['unit_id', 'document_category_id', 'number', 'name', 'related_document_id'])));
                $v = DocumentVersion::create(array_intersect_key($d, array_flip(['version', 'revision', 'approved_on', 'effective_on', 'status', 'source_url'])) + ['quality_document_id' => $doc->id, 'path' => $path, 'original_name' => $r->file('file')?->getClientOriginalName(), 'uploaded_by' => $r->user()->id]);
                Audit::record('document.version.created', $doc);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }if ($e instanceof QueryException) {
                return back()->withErrors(['version' => 'Nomor, versi, atau revisi sudah dipakai.'])->withInput($r->except(['password','password_confirmation','current_password','file']));
            }throw $e;
        }

        return back()->with('status', 'Versi dokumen disimpan. Riwayat versi terdahulu dipertahankan.');
    }

    public function update(Request $r, int $id)
    {
        $doc = QualityDocument::findOrFail($id);
        abort_unless(app(Access::class)->can($r->user(), 'documents.manage', $doc->unit_id), 403);
        $d = $r->validate(['name' => 'required|string|max:255', 'number' => 'required|string|max:100|unique:quality_documents,number,'.$doc->id, 'document_category_id' => 'required|exists:document_categories,id', 'related_document_id' => 'nullable|exists:quality_documents,id']);
        if (! empty($d['related_document_id'])) {
            abort_if($d['related_document_id'] == $doc->id, 422, 'Dokumen tidak dapat dihubungkan ke dirinya sendiri.');
            $related = QualityDocument::findOrFail($d['related_document_id']);
            abort_unless(app(Access::class)->can($r->user(), 'documents.view', $related->unit_id), 403);
        }DB::transaction(function () use ($doc, $d) {
            $before = $doc->toArray();
            $doc->update($d);
            Audit::record('document.updated', $doc, $before);
        });

        return back()->with('status', 'Metadata dokumen diperbarui.');
    }

    public function download(Request $r, int $id)
    {
        $v = DocumentVersion::findOrFail($id);
        $doc = QualityDocument::findOrFail($v->quality_document_id);
        abort_unless(app(Access::class)->can($r->user(), 'documents.view', $doc->unit_id), 403);
        abort_unless($v->path, 404);

        return Storage::disk('local')->download($v->path, $v->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
