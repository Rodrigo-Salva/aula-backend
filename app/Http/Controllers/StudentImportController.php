<?php

namespace App\Http\Controllers;

use App\Actions\Student\ImportStudentsAction;
use App\DTOs\Student\ImportStudentsDto;
use App\Exports\StudentImportTemplate;
use App\Http\Requests\Student\ImportStudentsRequest;
use App\Support\Csv;

class StudentImportController extends Controller
{
    public function create()
    {
        return view('students.import');
    }

    public function template(StudentImportTemplate $template)
    {
        return response()->streamDownload(function () use ($template) {
            $out = Csv::open();
            $template->write($out);
            fclose($out);
        }, 'plantilla-alumnos.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(ImportStudentsRequest $request, ImportStudentsAction $action)
    {
        $count = $action->execute(ImportStudentsDto::fromRequest($request));

        return redirect()->route('students.index')->with('success', $count.' alumnos importados correctamente.');
    }
}
