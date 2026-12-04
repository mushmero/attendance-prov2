<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class VerifyDeviceSignature
{
    public const REPLAY_WINDOW_SECONDS = 300;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $deviceUid = $request->header('X-Device-Uid') ?: $request->input('device_uid');

        if (! is_string($token) || $token === '' || ! is_string($deviceUid) || trim($deviceUid) === '') {
            return response()->json(['message' => 'Unauthenticated device.'], 401);
        }

        $device = Device::query()
            ->where('device_uid', Str::upper(trim($deviceUid)))
            ->first();

        if ($device === null) {
            return response()->json(['message' => 'Unauthenticated device.'], 401);
        }

        $tokenHash = hash('sha256', $token);
        if (! hash_equals((string) $device->api_token_hash, $tokenHash)) {
            return response()->json(['message' => 'Unauthenticated device.'], 401);
        }

        if (! $device->is_active) {
            return response()->json(['message' => 'Device is inactive.'], 403);
        }

        $whitelist = $device->ip_whitelist;
        if (is_array($whitelist) && $whitelist !== []) {
            $clientIp = (string) $request->ip();
            if ($clientIp === '' || ! IpUtils::checkIp($clientIp, $whitelist)) {
                return response()->json(['message' => 'IP address is not whitelisted for this device.'], 403);
            }
        }

        $hmacSecret = $device->hmac_secret;
        if (is_string($hmacSecret) && $hmacSecret !== '') {
            $timestamp = $request->header('X-Device-Timestamp');
            $signature = $request->header('X-Device-Signature');

            if (! is_string($timestamp) || ! ctype_digit($timestamp) || ! is_string($signature) || $signature === '') {
                return response()->json(['message' => 'Missing device HMAC signature headers.'], 401);
            }

            if (abs(time() - (int) $timestamp) > self::REPLAY_WINDOW_SECONDS) {
                return response()->json(['message' => 'Device signature timestamp outside replay window.'], 401);
            }

            $expectedSignature = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $hmacSecret);
            if (! hash_equals($expectedSignature, strtolower(trim($signature)))) {
                return response()->json(['message' => 'Invalid device signature.'], 401);
            }
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
