<?php

declare(strict_types=1);

namespace App\Listeners;

use Carbon\Carbon;
use Illuminate\Auth\Events\Logout;

class LogoutSuccess
{
    public function handle(Logout $event): void
    {
        if (! empty($event->user)) {
            $attributes = [
                'attributes' => [
                    'name' => $event->user->name,
                    'email' => $event->user->email,
                    'logged_out' => Carbon::now(),
                ],
            ];
        } else {
            $attributes = [
                'attributes' => [
                    'name' => 'System auto logout',
                    'logged_out' => Carbon::now(),
                ],
            ];
        }

        activity('Logout')
            ->by($event->user)
            ->withProperties($attributes)
            ->log('Logout successful');
    }
}
