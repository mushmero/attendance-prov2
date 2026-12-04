<?php

declare(strict_types=1);

namespace App\Listeners;

use Carbon\Carbon;
use Illuminate\Auth\Events\Login;

class LoginSuccess
{
    public function handle(Login $event): void
    {
        activity('Login')
            ->by($event->user)
            ->withProperties([
                'attributes' => [
                    'name' => $event->user->name,
                    'email' => $event->user->email,
                    'logged_in' => Carbon::now(),
                ],
            ])
            ->log('Login successful');
    }
}
