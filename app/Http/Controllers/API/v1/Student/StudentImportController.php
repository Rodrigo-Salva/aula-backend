<?php

namespace App\Http\Controllers\API\v1\Student;

use App\Actions\v1\Student\ImportStudentsAction;
use App\DTOs\v1\Student\ImportStudentsDto;
use App\Exports\StudentImportTemplate;
use App\Http\Controllers\API\v1\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\v1\Student\ImportStudentsRequest;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;

class StudentImportController extends Controller
{
    public function template(StudentImportTemplate $template)
    {
        return response()->streamDownload(function () use ($template) {
            $out = Csv::open();
            $template->write($out);
            fclose($out);
        }, 'plantilla-alumnos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(ImportStudentsRequest $request, ImportStudentsAction $action): JsonResponse
    {
        $count = $action->execute(ImportStudentsDto::fromRequest($request));

        return ApiResponse::createResponse()->withStatusCode(201)->withMessage($count.' alumnos importados correctamente.')->withData(['imported' => $count])->build();
    }
}
