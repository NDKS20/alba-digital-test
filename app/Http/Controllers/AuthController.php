<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Services\AuthService;
use App\Models\User;
use App\Helpers\Error;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->only('username', 'password');
        $payload = AuthService::attempt($credentials);

        return $this->respond($payload);
    }

    public function logout()
    {
        AuthService::logout();

        return $this->respond([
            'status' => 'success',
            'message' => 'Berhasil logout',
        ]);
    }

    public function refresh()
    {
        $payload = AuthService::refresh();

        return $this->respond($payload);
    }

    public function me()
    {
        return $this->respond(AuthService::me());
    }

    public function register(Request $request)
    {
        $data = User::validate($request->all());

        if ($data instanceof Error) {
            return $this->respondError($data);
        }

        $payload = AuthService::register($data);

        if ($payload instanceof Error) {
            return $this->respondError($payload);
        }

        return $this->respond($payload, 201);
    }
}
