<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\ModuleTagRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

abstract class BaseModuleTagController extends Controller
{
    /** @var class-string<Model> */
    protected string $modelClass;

    protected string $viewPrefix;

    protected string $routePrefix;

    protected string $title;

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $items = $this->modelClass::query()
            ->with('user')
            ->where('user_id', auth()->id())
            ->get();

        $heads = [
            'Name',
            'Tag',
            'User',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($items as $item) {
            $data[] = [
                e($item->name),
                e($item->tag),
                e($item->user?->name ?? ''),
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $item->id),
                    deleteUrl: route($this->routePrefix.'.delete', $item->id),
                    showUrl: route($this->routePrefix.'.show', $item->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null],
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
        return view($this->viewPrefix.'.create', [
            'title' => $this->title,
            'table_title' => 'Create '.$this->title,
        ]);
    }

    public function store(ModuleTagRequest $request): RedirectResponse
    {
        $store = $this->modelClass::create([
            'name' => $request->validated('name'),
            'tag' => $request->validated('tag'),
            'user_id' => auth()->id(),
        ]);

        if ($store) {
            flash($this->title.' created successfully')->success();
        } else {
            flash('Unable to create '.$this->title)->error();
        }

        return back();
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

    public function edit(string $id): View
    {
        $data = $this->findOwnedOrFail($id);

        return view($this->viewPrefix.'.edit', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Edit '.$this->title,
        ]);
    }

    public function update(ModuleTagRequest $request, string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);

        $updated = $record->update([
            'name' => $request->validated('name'),
            'tag' => $request->validated('tag'),
        ]);

        if ($updated) {
            flash($this->title.' updated successfully')->success();
        } else {
            flash('Unable to update '.$this->title)->error();
        }

        return back();
    }

    public function destroy(string $id): RedirectResponse
    {
        $record = $this->findOwnedOrFail($id);
        $record->delete();

        flash($this->title.' deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    protected function findOwnedOrFail(string $id): Model
    {
        return $this->modelClass::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
