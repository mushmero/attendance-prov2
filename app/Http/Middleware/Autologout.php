<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class Autologout
{
    protected Store $session;

    protected int $timeout;

    public function __construct(Store $session)
    {
        $this->session = $session;
        $this->timeout = (int) config('session.lifetime', 120) * 60;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isLoggedIn = $request->path() !== 'logout';
        $lastActive = $this->session->get('last_active');

        if (! $lastActive) {
            $this->session->put('last_active', Carbon::now()->timestamp);
        } elseif (Carbon::now()->diffInSeconds(Carbon::createFromTimestamp((int) $lastActive), true) > $this->timeout) {
            $this->session->forget('last_active');
            Session::flush();

            Auth::logout();
            flash('Due to inactivity you have been logged out')->error();

            return Redirect::to('login');
        }

        if ($isLoggedIn) {
            $this->session->put('last_active', Carbon::now()->timestamp);
        } else {
            $this->session->forget('last_active');
        }

        return $next($request);
    }
}
