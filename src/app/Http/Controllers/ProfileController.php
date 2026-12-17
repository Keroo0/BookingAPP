<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile', [
            'role' => $request->user()->role,
            'user' => $request->user()->only(['name', 'phone', 'email']),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        try {
            $request->user()->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            // Another account can claim the email after validation.
            throw ValidationException::withMessages(['email' => UpdateProfileRequest::EMAIL_TAKEN]);
        }

        Inertia::flash('saved', true);

        return to_route('profile');
    }
}
