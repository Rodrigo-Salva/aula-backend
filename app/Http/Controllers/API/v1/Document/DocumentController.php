<?php

namespace App\Http\Controllers\API\v1\Document;

use App\Actions\v1\Document\ReviewDocumentAction;
use App\Actions\v1\Document\UploadDocumentAction;
use App\DTOs\v1\Document\ReviewDocumentDto;
use App\DTOs\v1\Document\UploadDocumentDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Document\ReviewDocumentRequest;
use App\Http\Requests\API\v1\Document\UploadDocumentRequest;
use App\Http\Resources\v1\StudentDocumentResource;
use App\Models\Student;
use App\Models\StudentDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request, Student $student)
    {
        Gate::authorize('view', $student);
        // Quién revisó (cuenta, correo y permisos) es un dato interno: no se entrega a las familias.
        $documents = $student->documents()->when($request->user()->isStaffViewer(), fn ($q) => $q->with('reviewer'))->latest('id')->get();

        return StudentDocumentResource::collection($documents);
    }

    public function store(UploadDocumentRequest $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);
        $user = $request->user();
        abort_unless(
            $user->hasPermission('students.manage') || $user->hasPermission('documents.review')
                || ($user->hasPermission('portal.view') && $user->students()->whereKey($student->id)->exists()),
            403, 'No tienes permiso para cargar documentos.',
        );

        return (new UploadDocumentAction(new StudentDocument))->execute(UploadDocumentDto::fromRequest($request));
    }

    public function download(StudentDocument $document)
    {
        Gate::authorize('view', $document->student);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(ReviewDocumentRequest $request, StudentDocument $document): JsonResponse
    {
        return (new ReviewDocumentAction($document))->execute(ReviewDocumentDto::fromRequest($request));
    }
}
