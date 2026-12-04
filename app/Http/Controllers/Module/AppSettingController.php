<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAppSettingRequest;
use App\Http\Requests\UpdateAppSettingRequest;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AppSettingController extends Controller
{
    protected string $title = 'App Settings';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $array = AppSetting::query()
            ->with('user')
            ->where('user_id', auth()->id())
            ->get();

        $heads = [
            'Parameter',
            'Value',
            'User',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($array as $arr) {
            $data[] = [
                e($arr->parameter),
                e((string) $arr->value),
                e($arr->user?->name ?? ''),
                $this->renderActionButtons(
                    editUrl: route('app_setting.edit', $arr->id),
                    deleteUrl: route('app_setting.delete', $arr->id),
                    showUrl: route('app_setting.show', $arr->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[0, 'asc']],
            'columns' => [null, null, null, null],
        ];

        return view('modules.appsetting.list', [
            'heads' => $heads,
            'config' => $config,
            'title' => $this->title,
            'table_title' => $this->title.' List',
        ]);
    }

    public function create(): View
    {
        return view('modules.appsetting.create', [
            'title' => $this->title,
            'table_title' => 'Create '.$this->title,
        ]);
    }

    public function store(StoreAppSettingRequest $request): RedirectResponse
    {
        $store = AppSetting::create([
            'parameter' => $request->validated('parameter'),
            'value' => $request->validated('value'),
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

        return view('modules.appsetting.show', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Detail '.$this->title,
        ]);
    }

    public function edit(string $id): View
    {
        $data = $this->findOwnedOrFail($id);

        return view('modules.appsetting.edit', [
            'data' => $data,
            'title' => $this->title,
            'table_title' => 'Edit '.$this->title,
        ]);
    }

    public function update(UpdateAppSettingRequest $request, string $id): RedirectResponse
    {
        $setting = $this->findOwnedOrFail($id);

        $updated = $setting->update([
            'parameter' => $request->validated('parameter'),
            'value' => $request->validated('value'),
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
        $setting = $this->findOwnedOrFail($id);
        $setting->delete();

        flash($this->title.' deleted successfully')->success();

        return redirect()->route('app_setting');
    }

    private function findOwnedOrFail(string $id): AppSetting
    {
        return AppSetting::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
