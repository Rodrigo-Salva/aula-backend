<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\DocumentCompliance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Student $student)
    {
        Gate::authorize('read-student', $student);
        $student->load(['documents' => fn ($q) => $q->latest('id'), 'documents.reviewer']);

        return view('documents.index', compact('student'));
    }

    public function store(Request $request, Student $student)
    {
        Gate::authorize('read-student', $student);
        $data = $request->validate(['kind' => ['required', Rule::in(array_keys(StudentDocument::KINDS))], 'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120']]);
        $file = $request->file('file');
        $path = $file->store('student-documents/'.$student->id, 'local');
        abort_unless($path, 500, 'No se pudo guardar el documento.');
        try {
            DB::transaction(fn () => StudentDocument::create(['student_id' => $student->id, 'user_id' => $request->user()->id, 'kind' => $data['kind'], 'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'path' => $path, 'mime' => $file->getMimeType(), 'status' => 'pending']));
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return back()->with('success', 'Documento recibido. Está pendiente de revisión.');
    }

    public function download(StudentDocument $document)
    {
        Gate::authorize('read-student', $document->student);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(Request $request, StudentDocument $document)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])], 'review_note' => ['required_if:status,rejected', 'nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($document, $data, $request) {
            $document->update($data + ['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
            app(DocumentCompliance::class)->syncStudent($document->student);
        });

        return back()->with('success', 'Revisión guardada.');
    }
}
