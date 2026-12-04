<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Models\People;
use App\Services\PeopleAnonymizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ComplianceController extends Controller
{
    public function __construct(
        private readonly PeopleAnonymizerService $anonymizer,
    ) {}

    public function anonymize(string $id): RedirectResponse
    {
        $person = People::query()->findOrFail($id);
        abort_unless(Gate::allows('delete', $person), 404);

        $this->anonymizer->anonymize($person, auth()->user());

        flash('Staff personal data has been anonymized.')->success();

        return redirect()->route('people.show', $person->id);
    }

    public function exportPii(string $id): JsonResponse
    {
        $person = People::query()->findOrFail($id);
        abort_unless(Gate::allows('view', $person), 404);

        $payload = $this->anonymizer->exportPersonalData($person);
        $safePeopleNo = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $person->people_no) ?: (string) $person->id;
        $filename = 'pii-export-'.$safePeopleNo.'.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
