<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Exports\GeneralExportArray;
use App\Http\Controllers\Controller;
use App\Imports\PeopleImport;
use App\Services\PeopleNumberGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class PeopleImportController extends Controller
{
    protected string $title = 'Bulk Staff Import';

    public function __construct(
        private readonly PeopleNumberGenerator $peopleNumberGenerator,
    ) {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        return view('modules.people_import.index', [
            'title' => $this->title,
            'table_title' => $this->title,
        ]);
    }

    public function template(): GeneralExportArray
    {
        $headers = [
            'fullname',
            'level',
            'department',
            'unit',
            'branch',
            'gender',
            'employment_status',
            'joined_at',
        ];

        $sample = [
            [
                'Jane Doe',
                'L1',
                'IT',
                'DEV',
                'HQ',
                'Female',
                'active',
                '2026-01-15',
            ],
        ];

        return new GeneralExportArray(
            $headers,
            $sample,
            'People_Import_Template.xlsx',
            ExcelWriter::XLSX,
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);

        $user = auth()->user();
        $import = new PeopleImport(
            userId: (int) $user->id,
            peopleNumberGenerator: $this->peopleNumberGenerator,
            isSuperadmin: $user->hasRole('Superadmin'),
        );

        Excel::import($import, $request->file('file'));

        $imported = $import->getImportedCount();
        $errors = $import->getErrors();

        if ($imported > 0) {
            flash("Imported {$imported} staff record(s) successfully.")->success();
        }

        if ($errors !== []) {
            flash(count($errors).' row(s) failed validation during import.')->warning();

            return redirect()->route('people_import')->with('import_errors', $errors);
        }

        if ($imported === 0) {
            flash('No rows were imported from the uploaded file.')->warning();
        }

        return redirect()->route('people_import');
    }
}
