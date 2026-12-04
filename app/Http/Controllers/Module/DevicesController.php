<?php

declare(strict_types=1);

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceRequest;
use App\Models\Device;
use App\Models\PeopleCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DevicesController extends Controller
{
    protected string $viewPrefix = 'modules.devices';

    protected string $routePrefix = 'devices';

    protected string $title = 'Devices';

    public function __construct()
    {
        $this->middleware('autologout');
    }

    public function index(): View
    {
        $data = [];
        $devices = Device::query()
            ->where('user_id', auth()->id())
            ->orderBy('name')
            ->get();

        $heads = [
            'Device UID',
            'Name',
            'Type',
            'Location',
            'Heartbeat',
            'Status',
            ['label' => 'Actions', 'no-export' => true, 'width' => 5],
        ];

        foreach ($devices as $device) {
            $heartbeatBadge = $device->isOnline()
                ? '<span class="badge badge-success">Online</span>'
                : '<span class="badge badge-secondary">Offline</span>';

            $statusBadge = $device->is_active
                ? '<span class="badge badge-success">Active</span>'
                : '<span class="badge badge-danger">Inactive</span>';

            $data[] = [
                e($device->device_uid),
                e($device->name),
                e(strtoupper(str_replace('_', ' ', $device->type))),
                e($device->location ?? '-'),
                $heartbeatBadge,
                $statusBadge,
                $this->renderActionButtons(
                    editUrl: route($this->routePrefix.'.edit', $device->id),
                    deleteUrl: route($this->routePrefix.'.delete', $device->id),
                    showUrl: route($this->routePrefix.'.show', $device->id),
                ),
            ];
        }

        $config = [
            'data' => $data,
            'order' => [[1, 'asc']],
            'columns' => [null, null, null, null, null, null, null],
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
            'types' => Device::TYPES,
            'availableMethods' => array_merge(PeopleCredential::TYPES, ['kiosk', 'people_no', 'mobile']),
        ]);
    }

    public function store(DeviceRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $plainToken = Str::random(48);
        $hmacSecret = $request->boolean('enable_hmac') ? bin2hex(random_bytes(32)) : null;

        $device = Device::create([
            'name' => $validated['name'],
            'device_uid' => $validated['device_uid'],
            'type' => $validated['type'],
            'location' => $validated['location'] ?? null,
            'allowed_methods' => array_values($validated['allowed_methods']),
            'api_token_hash' => hash('sha256', $plainToken),
            'hmac_secret' => $hmacSecret,
            'is_active' => $request->boolean('is_active', true),
            'ip_whitelist' => $request->parsedIpWhitelist(),
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => $validated['geofence_radius_meters'] ?? null,
            'user_id' => auth()->id(),
        ]);

        session()->flash('flash_device_token', $plainToken);
        if ($hmacSecret !== null) {
            session()->flash('flash_device_hmac_secret', $hmacSecret);
        }

        flash('Device registered successfully. Copy the one-time API token below.')->success();

        return redirect()->route($this->routePrefix.'.show', $device->id);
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
            'types' => Device::TYPES,
            'availableMethods' => array_merge(PeopleCredential::TYPES, ['kiosk', 'people_no', 'mobile']),
        ]);
    }

    public function update(DeviceRequest $request, string $id): RedirectResponse
    {
        $device = $this->findOwnedOrFail($id);
        $validated = $request->validated();

        $payload = [
            'name' => $validated['name'],
            'device_uid' => $validated['device_uid'],
            'type' => $validated['type'],
            'location' => $validated['location'] ?? null,
            'allowed_methods' => array_values($validated['allowed_methods']),
            'is_active' => $request->boolean('is_active'),
            'ip_whitelist' => $request->parsedIpWhitelist(),
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'geofence_radius_meters' => $validated['geofence_radius_meters'] ?? null,
        ];

        if ($request->boolean('enable_hmac')) {
            if (! is_string($device->hmac_secret) || $device->hmac_secret === '') {
                $newHmac = bin2hex(random_bytes(32));
                $payload['hmac_secret'] = $newHmac;
                session()->flash('flash_device_hmac_secret', $newHmac);
            }
        } else {
            $payload['hmac_secret'] = null;
        }

        $updated = $device->update($payload);

        if ($updated) {
            flash('Device updated successfully')->success();
        } else {
            flash('Unable to update Device')->error();
        }

        return redirect()->route($this->routePrefix.'.show', $device->id);
    }

    public function rotateToken(string $id): RedirectResponse
    {
        $device = $this->findOwnedOrFail($id);
        $plainToken = Str::random(48);

        $payload = [
            'api_token_hash' => hash('sha256', $plainToken),
        ];

        if (is_string($device->hmac_secret) && $device->hmac_secret !== '') {
            $newHmac = bin2hex(random_bytes(32));
            $payload['hmac_secret'] = $newHmac;
            session()->flash('flash_device_hmac_secret', $newHmac);
        }

        $device->update($payload);
        session()->flash('flash_device_token', $plainToken);

        flash('Device API token rotated. Copy the new one-time token below.')->success();

        return redirect()->route($this->routePrefix.'.show', $device->id);
    }

    public function destroy(string $id): RedirectResponse
    {
        $device = $this->findOwnedOrFail($id);
        $device->delete();

        flash('Device deleted successfully')->success();

        return redirect()->route($this->routePrefix);
    }

    private function findOwnedOrFail(string $id): Device
    {
        return Device::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);
    }
}
