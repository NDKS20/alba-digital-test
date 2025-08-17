<?php

namespace App\Listeners;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\User;
use App\Mail\PostCreatedMail;
use App\Events\PostCreated;

class SendPostNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(PostCreated $event): void
    {
        // Get all verified users to send notifications
        $users = User::whereNotNull('email_verified_at')
            ->where('is_active', true)
            ->get();

        foreach ($users as $user) {
            Mail::to($user->email)->send(new PostCreatedMail($event->post, $user));
        }
    }
}
