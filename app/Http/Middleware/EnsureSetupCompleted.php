<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\SetupService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSetupCompleted
{
    public function __construct(
        private readonly SetupService $setupService,
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() && ! config('attendance.enforce_setup_in_tests', false)) {
            return $next($request);
        }

        if ($this->setupService->isCompleted()) {
            return $next($request);
        }

        if ($request->routeIs('setup.*', 'login', 'logout', 'welcome*', 'password.*') || $request->is('up', 'api/*')) {
            return $next($request);
        }

        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->hasRole('Superadmin')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Initial application setup is required.',
                    'redirect' => route('setup.index'),
                ], 409);
            }

            return redirect()->route('setup.index');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Application setup is pending. Please contact your Superadmin.',
            ], 503);
        }

        return response()->view('setup.pending', [], 503);
    }
}
