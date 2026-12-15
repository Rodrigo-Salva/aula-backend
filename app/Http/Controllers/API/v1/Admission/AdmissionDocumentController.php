<?php

namespace App\Http\Controllers\API\v1\Admission;

use App\Http\Controllers\Controller;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdmissionDocumentController extends Controller
{
    public function store(Request $request, AdmissionApplication $admission): JsonResponse
    {
        abort_if($admission->status === 'enrolled', 422, 'La admisión ya fue cerrada.');
        $data = $request->validate(['kind' => ['required', 'string', 'max:50'], 'file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png']]);
        $file = $data['file'];
        $path = $file->store('schools/'.app(TenantContext::class)->id().'/admissions/'.$admission->id, 'local');
        abort_unless($path, 500, 'No se pudo almacenar el documento.');
        $document = AdmissionDocument::create([
            'admission_application_id' => $admission->id, 'user_id' => $request->user()->id, 'kind' => $data['kind'],
            'original_name' => $file->getClientOriginalName(), 'path' => $path, 'mime' => $file->getMimeType(), 'status' => 'pending',
        ]);

        return response()->json(['message' => 'Documento cargado.', 'data' => $document], 201);
    }

    public function review(Request $request, AdmissionDocument $document): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'review_note' => [Rule::requiredIf($request->input('status') === 'rejected'), 'nullable', 'string', 'max:500']]);
        $document->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);

        return response()->json(['message' => 'Documento revisado.', 'data' => $document->refresh()]);
    }

    public function download(AdmissionDocument $document)
    {
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
