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
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Student $student)
    {
        Gate::authorize('view', $student);

        return StudentDocumentResource::collection($student->documents()->with('reviewer')->latest('id')->get());
    }

    public function store(UploadDocumentRequest $request, Student $student, UploadDocumentAction $action): StudentDocumentResource
    {
        return new StudentDocumentResource($action->execute($student, UploadDocumentDto::fromRequest($request)));
    }

    public function download(StudentDocument $document)
    {
        Gate::authorize('view', $document->student);
        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    public function review(ReviewDocumentRequest $request, StudentDocument $document, ReviewDocumentAction $action): StudentDocumentResource
    {
        $action->execute($document, ReviewDocumentDto::fromRequest($request));

        return new StudentDocumentResource($document->refresh()->load('reviewer'));
    }
}
