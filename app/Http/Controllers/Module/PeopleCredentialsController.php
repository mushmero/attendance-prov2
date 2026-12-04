<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeopleCredentialRequest;
use App\Models\People;
use App\Models\PeopleCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PeopleCredentialsController extends Controller
{
    protected string $viewPrefix = 'modules.people_credentials';

    protected string $routePrefix = 'people_credentials';

    protected string $title = 'Credentials';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $credentials = PeopleCredential::query()
            ->with('person')
            ->where('user_id', auth()->id())
            ->orderByDesc('id')
            ->get();

        $heads = [
            'Staff',
            'Type',
            'Credential UID',
            'Label',
            'Status',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($credentials as $credential) {
            $isActive = $credential->is_active && $credential->revoked_at === null;
            $statusBadge = $isActive
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-danger">Revoked</span>';

            $staffLabel = $credential->person !== null
                ? $credential->person->people_no.' - '.$credential->person->fullname
                : '-';

            $data[] = [
                e($staffLabel),
                e(strtoupper(str_replace('_', ' ', $credential->credential_type))),
                e($credential->credential_uid),
                e($credential->label ?? '-'),
                $statusBadge,
                $this->renderActionButtons(
                    deleteUrl: route($this->routePrefix.'.delete', $credential->id),
                    showUrl: route($this->routePrefix.'.show', $credential->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null, null, null],
        ];

        return view($this->viewPrefix.'.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List',
        ]);
    }

    public function create(): View
    {
        $people = People::query()
            ->where('user_id', auth()->id())
            ->orderBy('fullname')
            ->get();

        return view($this->viewPrefix.'.create', [
            'title' => $this->title,
            'table_title' => 'Bind Staff Credential',
            'people' => $people,
            'types' => PeopleCredential::TYPES,
        ]);
    }

    public function store(PeopleCredentialRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $credential = PeopleCredential::create([
            'people_id' => (int) $validated['people_id'],
            'credential_type' => $validated['credential_type'],
            'credential_uid' => $validated['credential_uid'],
            'label' => $validated['label'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'user_id' => auth()->id(),
        ]);

        if ($credential) {
            flash('Credential bound successfully')->success();
        } else {
            flash('Unable to bind credential')->error();
        }

        return redirect()->route($this->routePrefix);
    }

    public function show(string $id): View
    {
        $data = $this->findOwnedOrFail($id);

        return view($this->viewPrefix.'.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function revoke(string $id): RedirectResponse
    {
        $credential = $this->findOwnedOrFail($id);

        $credential->update([
            'is_active' => false,
            'revoked_at' => now(),
        ]);

        flash('Credential revoked successfully')->success();

        return redirect()->route($this->routePrefix.'.show', $credential->id);
    }

    public function destroy(string $id): RedirectResponse
    {
        $credential = $this->findOwnedOrFail($id);
        $credential->delete();

        flash('Credential deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    private function findOwnedOrFail(string $id): PeopleCredential
    {
        return PeopleCredential::query()
            ->with('person')
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
