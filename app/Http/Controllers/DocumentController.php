<?php

namespace App\Http\Controllers;

use App\Actions\Document\ReviewDocumentAction;
use App\Actions\Document\UploadDocumentAction;
use App\DTOs\Document\ReviewDocumentDto;
use App\DTOs\Document\UploadDocumentDto;
use App\Http\Requests\Document\ReviewDocumentRequest;
use App\Http\Requests\Document\UploadDocumentRequest;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Student $student)
    {
        Gate::authorize('view', $student);
        $student->load(['documents' => fn ($q) => $q->latest('id'), 'documents.reviewer']);

        return view('documents.index', compact('student'));
    }

    public function store(UploadDocumentRequest $request, Student $student, UploadDocumentAction $action)
    {
        $action->execute($student, UploadDocumentDto::fromRequest($request));

        return back()->with('success', 'Documento recibido. Está pendiente de revisión.');
    }

    public function download(StudentDocument $document)
    {
        Gate::authorize('view', $document->student);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(ReviewDocumentRequest $request, StudentDocument $document, ReviewDocumentAction $action)
    {
        $action->execute($document, ReviewDocumentDto::fromRequest($request));

        return back()->with('success', 'Revisión guardada.');
    }
}
