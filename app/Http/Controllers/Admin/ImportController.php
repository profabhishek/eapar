<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\EmployeeImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ImportController extends Controller
{
    public function show(): View
    {
        return view('admin.import');
    }

    public function template(): Response
    {
        return response(EmployeeImport::template(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="eapar_employee_template.xlsx"',
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx', 'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip,application/octet-stream'],
        ], ['file.mimes' => 'Upload the .xlsx template (Excel 2007 or later).']);

        $result = EmployeeImport::import($request->file('file')->getRealPath(), $request->user());

        if (! $result['ok']) {
            return back()->with('import_errors', $result['errors']);
        }

        return back()->with('status', "Import complete: {$result['created']} new employee(s) created and sent a set-password email; {$result['updated']} existing employee(s) updated.");
    }
}
