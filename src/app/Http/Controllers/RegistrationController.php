<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class RegistrationController extends Controller
{
    public function store(RegisterRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        try {
            $customer = User::create($data);
        } catch (UniqueConstraintViolationException) {
            // Another registration can claim the email after validation.
            throw ValidationException::withMessages(['email' => RegisterRequest::EMAIL_TAKEN]);
        }

        if ($request->expectsJson()) {
            return response()->json(['id' => $customer->id], 201);
        }

        Inertia::flash('registered', true);

        return to_route('home');
    }
}
