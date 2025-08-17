<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Auth\Events\Verified;
use App\Models\User;
use App\Helpers\Error;

class EmailVerificationController extends Controller
{
    use \App\Helpers\Respondable;
    /**
     * Send email verification notification
     */
    public function send(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->respond([
                'message' => 'Email sudah terverifikasi'
            ]);
        }

        $user->sendEmailVerificationNotification();

        return $this->respond([
            'message' => 'Link verifikasi email telah dikirim'
        ]);
    }

    /**
     * Verify email address
     */
    public function verify(Request $request)
    {
        // Get user ID from URL parameter
        $userId = $request->route('id');
        $hash = $request->route('hash');

        // Find the user by ID
        $user = User::findOrFail($userId);

        // Verify the hash matches the user's email
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            return $this->respondError(new Error('Link verifikasi tidak valid', 400));
        }

        // Check if URL signature is valid
        if (!URL::hasValidSignature($request)) {
            return $this->respondError(new Error('Link verifikasi expired atau tidak valid', 400));
        }

        if ($user->hasVerifiedEmail()) {
            return $this->respond([
                'message' => 'Email sudah terverifikasi'
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $this->respond([
            'message' => 'Email berhasil diverifikasi'
        ]);
    }

    /**
     * Check email verification status
     */
    public function status(Request $request)
    {
        return $this->respond([
            'is_verified' => $request->user()->hasVerifiedEmail()
        ]);
    }
}
