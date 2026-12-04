<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Device;
use App\Models\PeopleCredential;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('device_uid') && is_string($this->input('device_uid'))) {
            $this->merge([
                'device_uid' => strtoupper(trim($this->input('device_uid'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $deviceId = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:100'],
            'device_uid' => [
                'required',
                'string',
                'max:100',
                Rule::unique('devices', 'device_uid')->ignore($deviceId),
            ],
            'type' => ['required', 'string', Rule::in(Device::TYPES)],
            'location' => ['nullable', 'string', 'max:150'],
            'allowed_methods' => ['required', 'array', 'min:1'],
            'allowed_methods.*' => [
                'required',
                'string',
                Rule::in(array_merge(PeopleCredential::TYPES, ['kiosk', 'people_no', 'mobile'])),
            ],
            'is_active' => ['nullable', 'boolean'],
            'enable_hmac' => ['nullable', 'boolean'],
            'ip_whitelist' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['nullable', 'integer', 'min:1', 'max:50000'],
        ];
    }

    /**
     * Parse comma/newline-separated IP/CIDR whitelist input into a clean list.
     *
     * @return list<string>|null
     */
    public function parsedIpWhitelist(): ?array
    {
        $raw = $this->input('ip_whitelist');
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $items = preg_split('/[\r\n,]+/', $raw) ?: [];
        $cleaned = array_values(array_filter(array_map('trim', $items), static fn (string $ip): bool => $ip !== ''));

        return $cleaned === [] ? null : $cleaned;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->parsedIpWhitelist();
            if ($items === null) {
                return;
            }

            foreach ($items as $entry) {
                if (! $this->isValidIpOrCidr($entry)) {
                    $validator->errors()->add('ip_whitelist', "Invalid IP or CIDR entry: {$entry}");

                    return;
                }
            }
        });
    }

    private function isValidIpOrCidr(string $entry): bool
    {
        if (filter_var($entry, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (! str_contains($entry, '/')) {
            return false;
        }

        [$ip, $prefix] = explode('/', $entry, 2);
        if (! ctype_digit($prefix)) {
            return false;
        }

        $mask = (int) $prefix;
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $mask >= 0 && $mask <= 32;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $mask >= 0 && $mask <= 128;
        }

        return false;
    }
}
