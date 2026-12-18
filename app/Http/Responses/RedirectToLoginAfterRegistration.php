<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

class RedirectToLoginAfterRegistration implements RegisterResponseContract
{
    public function toResponse($request): Response
    {
        Auth::guard(config('fortify.guard'))->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return new JsonResponse(['message' => 'Pendaftaran berhasil. Silakan masuk.'], 201);
        }

        return redirect()->route('login')->with('status', 'Pendaftaran berhasil. Silakan masuk dengan akun Anda.');
    }
}
